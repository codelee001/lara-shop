<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\Product;
use App\Models\Station;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * 订单提交前触发的 Hook 事件
 * 插件可监听此事件以修改或拒绝订单
 */
final class BeforeOrderSubmit
{
    use Dispatchable;

    private bool $rejected = false;
    private string $rejectionReason = '';

    public function __construct(
        public readonly Station  $station,
        public readonly Product  $product,
        public readonly int      $quantity,
        public readonly array    $params,
        public readonly ?User    $user = null,
    ) {}

    public function reject(string $reason): void
    {
        $this->rejected        = true;
        $this->rejectionReason = $reason;
    }

    public function isRejected(): bool
    {
        return $this->rejected;
    }

    public function getRejectionReason(): string
    {
        return $this->rejectionReason;
    }
}
