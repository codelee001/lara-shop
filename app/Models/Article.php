<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class Article extends Model
{
    protected $table = 'gm_articles';

    protected $fillable = [
        'station_id',
        'title',
        'slug',
        'content',
        'category',
        'seo_keywords',
        'seo_description',
        'is_published',
        'is_deleted',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
            'is_deleted'   => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    public function station(): BelongsTo
    {
        return $this->belongsTo(Station::class, 'station_id');
    }

    /**
     * 软删除（标记 is_deleted，路由返回 410）
     */
    public function softDelete(): void
    {
        $this->is_deleted = true;
        $this->save();
    }

    public function isDeleted(): bool
    {
        return (bool) $this->is_deleted;
    }
}
