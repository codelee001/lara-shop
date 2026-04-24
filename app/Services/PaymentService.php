<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\OrderStatus;
use App\Events\AfterPaymentSuccess;
use App\Exceptions\InvalidPaymentSignatureException;
use App\Exceptions\OrderAlreadyPaidException;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Station;
use App\Support\Payment\CallbackResult;
use App\Support\Payment\EpayAdapter;
use App\Support\Payment\PaymentAdapterInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

final class PaymentService
{
    /**
     * 根据分站配置获取支付适配器
     */
    public function getAdapter(Station $station, string $channel = 'epay'): PaymentAdapterInterface
    {
        $config = $station->payment_config ?? [];

        return match($channel) {
            'epay' => new EpayAdapter(
                apiUrl: $config['epay_url'] ?? config('payment.epay.url', ''),
                pid:    $config['epay_pid'] ?? config('payment.epay.pid', ''),
                key:    $config['epay_key'] ?? config('payment.epay.key', ''),
            ),
            default => throw new \InvalidArgumentException("不支持的支付渠道：{$channel}"),
        };
    }

    /**
     * 生成支付跳转链接
     */
    public function buildPaymentUrl(
        Order   $order,
        Station $station,
        string  $payType = 'alipay',
        string  $channel = 'epay',
    ): string {
        $adapter = $this->getAdapter($station, $channel);

        return $adapter->buildPaymentUrl(
            orderNo:   $order->order_no,
            amount:    (string) $order->total_amount,
            subject:   $order->product->name,
            notifyUrl: route('payment.callback', ['channel' => $channel]),
            returnUrl: route('payment.return', ['channel' => $channel]),
            payType:   $payType,
        );
    }

    /**
     * 处理支付回调（幂等）
     *
     * @throws InvalidPaymentSignatureException
     * @throws OrderAlreadyPaidException
     */
    public function handleCallback(
        array   $params,
        Station $station,
        string  $channel = 'epay',
    ): Order {
        $adapter = $this->getAdapter($station, $channel);

        // 1. 验证签名
        if (! $adapter->verifyCallback($params)) {
            throw new InvalidPaymentSignatureException();
        }

        $result = $adapter->parseCallback($params);

        if (! $result->isSuccess()) {
            throw new \RuntimeException('支付未成功');
        }

        return DB::transaction(function () use ($result, $station, $channel, $params) {
            // 2. 查找订单（加锁防并发）
            $order = Order::where('order_no', $result->orderNo)
                ->where('station_id', $station->id)
                ->lockForUpdate()
                ->first();

            if ($order === null) {
                throw new \RuntimeException("订单不存在：{$result->orderNo}");
            }

            // 3. 幂等性检查：已处理过的订单直接返回
            if ($order->status !== OrderStatus::Pending) {
                return $order;
            }

            // 4. 记录支付流水
            Payment::create([
                'order_id'      => $order->id,
                'trade_no'      => $result->tradeNo,
                'amount'        => $result->amount,
                'channel'       => $channel,
                'status'        => 'success',
                'callback_data' => $params,
                'paid_at'       => now(),
            ]);

            // 5. 触发支付成功处理
            $payment = $order->payments()->latest()->first();
            event(new AfterPaymentSuccess($order, $payment));

            app(OrderService::class)->handlePaymentSuccess($order);

            Log::info('支付回调处理成功', [
                'order_no' => $order->order_no,
                'trade_no' => $result->tradeNo,
                'amount'   => $result->amount,
            ]);

            return $order->fresh();
        });
    }
}
