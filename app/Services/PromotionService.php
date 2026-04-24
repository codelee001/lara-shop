<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\BalanceLogType;
use App\Models\Order;
use App\Models\Promotion;
use App\Models\User;
use Illuminate\Support\Facades\Log;

final class PromotionService
{
    public function __construct(
        private readonly BalanceService $balanceService,
    ) {}

    /**
     * 计算并发放推广奖励
     * 在支付成功后调用
     */
    public function handleOrderPromotion(Order $order): void
    {
        if ($order->user === null) {
            return; // 游客订单无推广
        }

        $referrerId = $order->user->referrer_id;
        if (! $referrerId) {
            return;
        }

        $referrer = User::find($referrerId);
        if ($referrer === null) {
            return;
        }

        $station      = $order->station;
        $promotionRate = (string) ($station->promotion_rate ?? '0');

        // 记录推广关系（即使比例为 0）
        $rewardAmount = bcmul((string) $order->total_amount, $promotionRate, 2);

        Promotion::create([
            'referrer_id'   => $referrerId,
            'referee_id'    => $order->user_id,
            'order_id'      => $order->id,
            'reward_amount' => $rewardAmount,
            'created_at'    => now(),
        ]);

        // 比例为 0 时不发放奖励
        if (bccomp($rewardAmount, '0', 2) <= 0) {
            return;
        }

        try {
            $this->balanceService->adjust(
                user:        $referrer,
                amount:      $rewardAmount,
                type:        BalanceLogType::Promotion,
                description: "推广奖励：{$order->user->name} 下单（{$order->order_no}）",
                relatedId:   $order->id,
                relatedType: Order::class,
            );
        } catch (\Throwable $e) {
            Log::error('推广奖励发放失败', [
                'referrer_id' => $referrerId,
                'order_no'    => $order->order_no,
                'error'       => $e->getMessage(),
            ]);
        }
    }

    /**
     * 计算奖励金额（不发放，仅计算）
     */
    public function calculateReward(string $orderAmount, string $promotionRate): string
    {
        return bcmul($orderAmount, $promotionRate, 2);
    }
}
