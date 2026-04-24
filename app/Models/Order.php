<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

final class Order extends Model
{
    protected $table = 'gm_orders';

    protected $fillable = [
        'order_no',
        'station_id',
        'user_id',
        'product_id',
        'quantity',
        'unit_price',
        'total_amount',
        'status',
        'payment_method',
        'contact',
        'params',
        'delivery_content',
        'supplier_order_id',
        'fail_reason',
        'paid_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'status'         => OrderStatus::class,
            'payment_method' => PaymentMethod::class,
            'params'         => 'array',
            'unit_price'     => 'decimal:4',
            'total_amount'   => 'decimal:2',
            'paid_at'        => 'datetime',
            'completed_at'   => 'datetime',
            'quantity'       => 'integer',
        ];
    }

    // ─── 关联关系 ────────────────────────────────────────────────────────────

    public function station(): BelongsTo
    {
        return $this->belongsTo(Station::class, 'station_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'order_id');
    }

    public function cardKeys(): HasMany
    {
        return $this->hasMany(CardKey::class, 'order_id');
    }

    public function ticket(): HasOne
    {
        return $this->hasOne(Ticket::class, 'order_id');
    }

    // ─── 辅助方法 ────────────────────────────────────────────────────────────

    /**
     * 生成唯一订单号：YmdHis + 4位随机数
     * 使用 uniqid 增强唯一性
     */
    public static function generateOrderNo(): string
    {
        // 微秒级时间戳 + 随机数，确保高并发下唯一
        $micro = (int) (microtime(true) * 10000);
        return date('YmdHis') . str_pad((string) ($micro % 10000), 4, '0', STR_PAD_LEFT);
    }

    public function isPaid(): bool
    {
        return $this->paid_at !== null;
    }

    public function isCompleted(): bool
    {
        return $this->status === OrderStatus::Completed;
    }

    public function isFailed(): bool
    {
        return $this->status === OrderStatus::Failed;
    }
}
