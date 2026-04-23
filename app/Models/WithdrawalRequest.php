<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\WithdrawalStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class WithdrawalRequest extends Model
{
    protected $table = 'gm_withdrawal_requests';

    protected $fillable = [
        'user_id',
        'station_id',
        'amount',
        'status',
        'account_info',
        'reject_reason',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'amount'      => 'decimal:2',
            'status'      => WithdrawalStatus::class,
            'reviewed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function station(): BelongsTo
    {
        return $this->belongsTo(Station::class, 'station_id');
    }

    public function isPending(): bool
    {
        return $this->status === WithdrawalStatus::Pending;
    }
}
