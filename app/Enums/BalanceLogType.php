<?php

declare(strict_types=1);

namespace App\Enums;

enum BalanceLogType: string
{
    case Recharge     = 'recharge';
    case Consume      = 'consume';
    case Refund       = 'refund';
    case Checkin      = 'checkin';
    case Promotion    = 'promotion';
    case Withdrawal   = 'withdrawal';
    case ManualAdjust = 'manual_adjust';

    public function label(): string
    {
        return match($this) {
            self::Recharge     => '充值',
            self::Consume      => '消费',
            self::Refund       => '退款',
            self::Checkin      => '签到奖励',
            self::Promotion    => '推广奖励',
            self::Withdrawal   => '提现',
            self::ManualAdjust => '人工调整',
        };
    }

    /**
     * 是否为增加余额的操作
     */
    public function isCredit(): bool
    {
        return match($this) {
            self::Recharge,
            self::Refund,
            self::Checkin,
            self::Promotion => true,
            default         => false,
        };
    }
}
