<?php

declare(strict_types=1);

namespace App\Support\Payment;

/**
 * 支付回调标准化结果（只读值对象）
 */
final readonly class CallbackResult
{
    public function __construct(
        public string $orderNo,
        public string $tradeNo,
        public string $amount,
        public string $status,   // 'success' | 'failed'
    ) {}

    public function isSuccess(): bool
    {
        return $this->status === 'success';
    }
}
