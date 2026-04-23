<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class AdminLog extends Model
{
    public $timestamps = false;

    protected $table = 'gm_admin_logs';

    protected $fillable = [
        'user_id',
        'action',
        'description',
        'ip_address',
        'context',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'context'    => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
