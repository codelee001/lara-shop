<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class Promotion extends Model
{
    public $timestamps = false;

    protected $table = 'gm_promotions';

    protected $fillable = ['referrer_id', 'referee_id', 'order_id', 'reward_amount', 'created_at'];

    protected function casts(): array
    {
        return [
            'reward_amount' => 'decimal:2',
            'created_at'    => 'datetime',
        ];
    }

    public function referrer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'referrer_id');
    }

    public function referee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'referee_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }
}
