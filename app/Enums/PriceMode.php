<?php

declare(strict_types=1);

namespace App\Enums;

enum PriceMode: string
{
    case Multiplier = 'multiplier';
    case Fixed      = 'fixed';

    public function label(): string
    {
        return match($this) {
            self::Multiplier => '倍数模式',
            self::Fixed      => '固定价格',
        };
    }
}
