<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class ApiSupplier extends Model
{
    protected $table = 'gm_api_suppliers';

    protected $fillable = [
        'name',
        'api_url',
        'api_key',
        'timeout_seconds',
        'max_retries',
        'fail_count',
        'fail_threshold',
        'is_active',
    ];

    protected $hidden = ['api_key'];

    protected function casts(): array
    {
        return [
            'is_active'       => 'boolean',
            'timeout_seconds' => 'integer',
            'max_retries'     => 'integer',
            'fail_count'      => 'integer',
            'fail_threshold'  => 'integer',
        ];
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'api_supplier_id');
    }

    public function apiLogs(): HasMany
    {
        return $this->hasMany(ApiLog::class, 'supplier_id');
    }

    /**
     * 是否已触发告警阈值
     */
    public function hasReachedFailThreshold(): bool
    {
        return $this->fail_count >= $this->fail_threshold;
    }
}
