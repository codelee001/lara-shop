<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\BalanceLogType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class BalanceLog extends Model
{
    public $timestamps = false;

    protected $table = 'gm_balance_logs';

    protected $fillable = [
        'user_id',
        'amount',
        'balance_after',
        'type',
        'description',
        'related_id',
        'related_type',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'amount'        => 'decimal:2',
            'balance_after' => 'decimal:2',
            'type'          => BalanceLogType::class,
            'created_at'    => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
