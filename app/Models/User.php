<?php

declare(strict_types=1);

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;

#[Fillable(['name', 'email', 'password', 'station_id', 'contact', 'referrer_id'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, TwoFactorAuthenticatable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at'       => 'datetime',
            'password'                => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
            'balance'                 => 'decimal:2',
            'frozen_balance'          => 'decimal:2',
            'is_banned'               => 'boolean',
            'is_super_admin'          => 'boolean',
        ];
    }

    // ─── 关联关系 ────────────────────────────────────────────────────────────

    public function station(): BelongsTo
    {
        return $this->belongsTo(Station::class, 'station_id');
    }

    /** 推广者（上级） */
    public function referrer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'referrer_id');
    }

    /** 被推广的下级用户 */
    public function referrals(): HasMany
    {
        return $this->hasMany(User::class, 'referrer_id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'user_id');
    }

    public function balanceLogs(): HasMany
    {
        return $this->hasMany(BalanceLog::class, 'user_id');
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class, 'user_id');
    }

    public function withdrawalRequests(): HasMany
    {
        return $this->hasMany(WithdrawalRequest::class, 'user_id');
    }

    public function promotionsAsReferrer(): HasMany
    {
        return $this->hasMany(Promotion::class, 'referrer_id');
    }

    // ─── 辅助方法 ────────────────────────────────────────────────────────────

    public function isSuperAdmin(): bool
    {
        return (bool) $this->is_super_admin;
    }

    public function isBanned(): bool
    {
        return (bool) $this->is_banned;
    }
}
