<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\BalanceLogType;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\ProductType;
use App\Events\AfterOrderCreated;
use App\Events\BeforeOrderSubmit;
use App\Exceptions\InsufficientBalanceException;
use App\Jobs\ProcessApiOrder;
use App\Models\Order;
use App\Models\Product;
use App\Models\Station;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class OrderService
{
    public function __construct(
        private readonly PriceService   $priceService,
        private readonly CardKeyService $cardKeyService,
        private readonly BalanceService $balanceService,
    ) {}

    /**
     * 创建订单
     * 包含：Hook 触发 → 价格计算 → 订单写入 → 余额支付处理
     */
    public function createOrder(
        Station       $station,
        Product       $product,
        int           $quantity,
        array         $params,
        PaymentMethod $paymentMethod,
        ?User         $user    = null,
        ?string       $contact = null,
    ): Order {
        // 触发 beforeOrderSubmit Hook（插件可拒绝订单）
        $event = new BeforeOrderSubmit($station, $product, $quantity, $params, $user);
        event($event);

        if ($event->isRejected()) {
            throw new \RuntimeException($event->getRejectionReason());
        }

        $unitPrice   = $this->priceService->getStationPrice($station, $product);
        $totalAmount = bcmul($unitPrice, (string) $quantity, 2);

        return DB::transaction(function () use (
            $station, $product, $quantity, $params,
            $paymentMethod, $user, $contact, $unitPrice, $totalAmount
        ) {
            $order = new Order();
            $order->order_no       = Order::generateOrderNo();
            $order->station_id     = $station->id;
            $order->user_id        = $user?->id;
            $order->product_id     = $product->id;
            $order->quantity       = $quantity;
            $order->unit_price     = $unitPrice;
            $order->total_amount   = $totalAmount;
            $order->status         = OrderStatus::Pending;
            $order->payment_method = $paymentMethod;
            $order->params         = $params;
            $order->contact        = $contact ?? $user?->contact;
            $order->save();

            event(new AfterOrderCreated($order));

            // 余额支付：直接扣减并进入处理流程
            if ($paymentMethod === PaymentMethod::Balance) {
                if ($user === null) {
                    throw new InsufficientBalanceException('游客无法使用余额支付');
                }

                $this->balanceService->adjust(
                    user:        $user,
                    amount:      '-' . $totalAmount,
                    type:        BalanceLogType::Consume,
                    description: "购买商品：{$product->name}（{$order->order_no}）",
                    relatedId:   $order->id,
                    relatedType: Order::class,
                );

                $this->handlePaymentSuccess($order);
            }

            return $order;
        });
    }

    /**
     * 支付成功后处理（支付回调或余额支付时调用）
     */
    public function handlePaymentSuccess(Order $order): void
    {
        $order->status  = OrderStatus::Processing;
        $order->paid_at = now();
        $order->save();

        $this->dispatchProcessing($order);
    }

    /**
     * 根据商品类型分发处理逻辑
     */
    private function dispatchProcessing(Order $order): void
    {
        match($order->product->product_type) {
            ProductType::ApiConnected => ProcessApiOrder::dispatch($order),
            ProductType::CardKey      => $this->cardKeyService->fulfillOrder($order),
            ProductType::SelfOperated => null, // 等待人工处理
        };
    }
}
