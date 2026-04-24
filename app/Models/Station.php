<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class Station extends Model
{
    use HasFactory;
    protected $table = 'gm_stations';

    protected $fillable = [
        'name',
        'domain',
        'theme',
        'is_active',
        'seo_config',
        'payment_config',
        'checkin_reward',
        'promotion_rate',
        'enforce_min_price',
    ];

    protected function casts(): array
    {
        return [
            'is_active'         => 'boolean',
            'seo_config'        => 'array',
            'payment_config'    => 'array',
            'checkin_reward'    => 'decimal:2',
            'promotion_rate'    => 'decimal:4',
            'enforce_min_price' => 'boolean',
        ];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'station_id');
    }

    public function categories(): HasMany
    {
        return $this->hasMany(Category::class, 'station_id');
    }

    public function priceTemplates(): HasMany
    {
        return $this->hasMany(PriceTemplate::class, 'station_id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'station_id');
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class, 'station_id');
    }

    public function articles(): HasMany
    {
        return $this->hasMany(Article::class, 'station_id');
    }

    public function withdrawalRequests(): HasMany
    {
        return $this->hasMany(WithdrawalRequest::class, 'station_id');
    }

    /**
     * 是否为主站（id=1）
     */
    public function isMainStation(): bool
    {
        return $this->id === 1;
    }
}
