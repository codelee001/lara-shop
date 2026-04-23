<?php

declare(strict_types=1);

namespace App\Enums;

enum OrderStatus: string
{
    case Pending    = 'pending';
    case Processing = 'processing';
    case Completed  = 'completed';
    case Failed     = 'failed';
    case Refunded   = 'refunded';
    case Cancelled  = 'cancelled';

    public function label(): string
    {
        return match($this) {
            self::Pending    => '待处理',
            self::Processing => '处理中',
            self::Completed  => '已完成',
            self::Failed     => '失败',
            self::Refunded   => '已退款',
            self::Cancelled  => '已取消',
        };
    }

    /**
     * 是否为终态（不可再流转）
     */
    public function isTerminal(): bool
    {
        return match($this) {
            self::Completed,
            self::Failed,
            self::Refunded,
            self::Cancelled => true,
            default         => false,
        };
    }

    /**
     * 是否满足退款条件
     */
    public function canRefund(): bool
    {
        return $this === self::Failed;
    }

    /**
     * 获取所有状态的标签映射（用于前端下拉）
     *
     * @return array<string, string>
     */
    public static function labelMap(): array
    {
        return array_column(
            array_map(
                fn (self $case) => ['value' => $case->value, 'label' => $case->label()],
                self::cases()
            ),
            'label',
            'value'
        );
    }
}
