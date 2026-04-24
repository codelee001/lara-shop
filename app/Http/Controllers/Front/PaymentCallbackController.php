<?php

declare(strict_types=1);

namespace App\Http\Controllers\Front;

use App\Exceptions\InvalidPaymentSignatureException;
use App\Http\Controllers\Controller;
use App\Models\Station;
use App\Services\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Inertia\Inertia;

final class PaymentCallbackController extends Controller
{
    public function __construct(
        private readonly PaymentService $paymentService,
    ) {}

    /**
     * 异步回调（服务器间通知）
     * 返回 "success" 字符串告知支付平台已处理
     */
    public function handle(Request $request, string $channel): Response
    {
        $station = app(Station::class);
        $params  = $request->all();

        try {
            $this->paymentService->handleCallback($params, $station, $channel);
            return response('success', 200);
        } catch (InvalidPaymentSignatureException $e) {
            return response('fail', 400);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('支付回调处理异常', [
                'channel' => $channel,
                'error'   => $e->getMessage(),
                'params'  => $params,
            ]);
            return response('fail', 500);
        }
    }

    /**
     * 同步回调（用户支付后跳转）
     * 展示支付结果页面
     */
    public function returnUrl(Request $request, string $channel): \Inertia\Response
    {
        $station  = app(Station::class);
        $orderNo  = $request->query('out_trade_no', '');
        $tradeNo  = $request->query('trade_no', '');

        // 同步回调仅展示结果，实际状态以异步回调为准
        $order = \App\Models\Order::where('order_no', $orderNo)
            ->where('station_id', $station->id)
            ->first();

        return Inertia::render('front/orders/payment-result', [
            'order_no' => $orderNo,
            'trade_no' => $tradeNo,
            'order'    => $order ? [
                'id'           => $order->id,
                'order_no'     => $order->order_no,
                'status'       => $order->status->value,
                'status_label' => $order->status->label(),
                'total_amount' => $order->total_amount,
            ] : null,
        ]);
    }
}
