<?php

declare(strict_types=1);

namespace App\Enums;

enum TicketStatus: string
{
    case Open    = 'open';
    case Replied = 'replied';
    case Closed  = 'closed';

    public function label(): string
    {
        return match($this) {
            self::Open    => '待处理',
            self::Replied => '已回复',
            self::Closed  => '已关闭',
        };
    }

    /**
     * 用户回复后应流转到的状态
     */
    public function afterUserReply(): self
    {
        return self::Open;
    }

    /**
     * 管理员回复后应流转到的状态
     */
    public function afterAdminReply(): self
    {
        return self::Replied;
    }

    /**
     * 是否允许用户继续回复
     */
    public function allowsUserReply(): bool
    {
        return $this !== self::Closed;
    }
}
