<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\CardKeyStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class CardKey extends Model
{
    protected $table = 'gm_card_keys';

    protected $fillable = [
        'product_id',
        'card_key',
        'status',
        'order_id',
        'used_at',
    ];

    protected function casts(): array
    {
        return [
            'status'  => CardKeyStatus::class,
            'used_at' => 'datetime',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    public function isAvailable(): bool
    {
        return $this->status === CardKeyStatus::Unused;
    }
}
