<?php

declare(strict_types=1);

namespace App\Enums;

enum ProductType: string
{
    case SelfOperated = 'self_operated';
    case ApiConnected = 'api_connected';
    case CardKey      = 'card_key';

    public function label(): string
    {
        return match($this) {
            self::SelfOperated => '自营',
            self::ApiConnected => 'API 对接',
            self::CardKey      => '卡密发卡',
        };
    }

    /**
     * 是否需要关联 API 供应商
     */
    public function requiresApiSupplier(): bool
    {
        return $this === self::ApiConnected;
    }

    /**
     * 是否需要卡密库存
     */
    public function requiresCardKeyStock(): bool
    {
        return $this === self::CardKey;
    }

    /**
     * 是否需要人工处理
     */
    public function requiresManualProcessing(): bool
    {
        return $this === self::SelfOperated;
    }
}
