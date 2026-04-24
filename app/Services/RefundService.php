<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\BalanceLogType;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Models\Order;

final class RefundService
{
    public function __construct(
        private readonly BalanceService $balanceService,
    ) {}

    /**
     * 退款处理
     * 仅当订单使用余额支付时自动退款，在线支付需人工处理
     */
    public function refundOrder(Order $order): void
    {
        if (! $order->status->canRefund()) {
            return;
        }

        if ($order->user === null) {
            // 游客订单无法自动退款
            return;
        }

        if ($order->payment_method === PaymentMethod::Balance) {
            $this->balanceService->adjust(
                user:        $order->user,
                amount:      (string) $order->total_amount,
                type:        BalanceLogType::Refund,
                description: "订单退款：{$order->order_no}",
                relatedId:   $order->id,
                relatedType: Order::class,
            );

            $order->status = OrderStatus::Refunded;
            $order->save();
        }
    }
}
