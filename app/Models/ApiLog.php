<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class ApiLog extends Model
{
    public $timestamps = false;

    protected $table = 'gm_api_logs';

    protected $fillable = [
        'supplier_id',
        'order_id',
        'method',
        'url',
        'request_data',
        'response_data',
        'http_status',
        'duration_ms',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'request_data'  => 'array',
            'response_data' => 'array',
            'http_status'   => 'integer',
            'duration_ms'   => 'integer',
            'created_at'    => 'datetime',
        ];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(ApiSupplier::class, 'supplier_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }
}
