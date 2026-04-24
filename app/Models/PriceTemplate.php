<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PriceMode;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class PriceTemplate extends Model
{
    use HasFactory;
    protected $table = 'gm_price_templates';

    protected $fillable = ['station_id', 'name', 'mode', 'multiplier', 'is_default'];

    protected function casts(): array
    {
        return [
            'mode'       => PriceMode::class,
            'multiplier' => 'decimal:4',
            'is_default' => 'boolean',
        ];
    }

    public function station(): BelongsTo
    {
        return $this->belongsTo(Station::class, 'station_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(PriceTemplateItem::class, 'template_id');
    }
}
