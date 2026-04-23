<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class PriceTemplateItem extends Model
{
    protected $table = 'gm_price_template_items';

    protected $fillable = ['template_id', 'product_id', 'fixed_price'];

    protected function casts(): array
    {
        return [
            'fixed_price' => 'decimal:4',
        ];
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(PriceTemplate::class, 'template_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }
}
