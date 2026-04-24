<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\Station;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * 用户注册前触发的 Hook 事件
 * 插件可监听此事件以拦截或修改注册数据
 */
final class BeforeUserRegister
{
    use Dispatchable;

    private bool $rejected = false;
    private string $rejectionReason = '';

    public function __construct(
        public readonly Station $station,
        public readonly array   $input,
    ) {}

    /**
     * 插件调用此方法拒绝注册
     */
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
