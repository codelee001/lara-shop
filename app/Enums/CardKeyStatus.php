<?php

declare(strict_types=1);

namespace App\Enums;

enum CardKeyStatus: string
{
    case Unused = 'unused';
    case Used   = 'used';
    case Voided = 'voided';

    public function label(): string
    {
        return match($this) {
            self::Unused => '未使用',
            self::Used   => '已使用',
            self::Voided => '已作废',
        };
    }
}
