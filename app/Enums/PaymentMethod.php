<?php

declare(strict_types=1);

namespace App\Enums;

enum PaymentMethod: string
{
    case Alipay     = 'alipay';
    case Wechat     = 'wechat';
    case QQ         = 'qq';
    case Balance    = 'balance';
    case ThirdParty = 'third_party';

    public function label(): string
    {
        return match($this) {
            self::Alipay     => '支付宝',
            self::Wechat     => '微信支付',
            self::QQ         => 'QQ 支付',
            self::Balance    => '余额支付',
            self::ThirdParty => '第三方聚合支付',
        };
    }

    /**
     * 是否为在线支付（需要跳转第三方）
     */
    public function isOnlinePayment(): bool
    {
        return $this !== self::Balance;
    }

    /**
     * 是否为余额支付
     */
    public function isBalance(): bool
    {
        return $this === self::Balance;
    }
}
