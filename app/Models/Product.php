<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ProductType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class Product extends Model
{
    use HasFactory;
    protected $table = 'gm_products';

    protected $fillable = [
        'category_id',
        'name',
        'description',
        'base_price',
        'min_quantity',
        'max_quantity',
        'product_type',
        'is_active',
        'api_supplier_id',
        'supplier_product_id',
        'params_config',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'base_price'   => 'decimal:4',
            'min_quantity' => 'integer',
            'max_quantity' => 'integer',
            'product_type' => ProductType::class,
            'is_active'    => 'boolean',
            'params_config' => 'array',
            'sort_order'   => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function apiSupplier(): BelongsTo
    {
        return $this->belongsTo(ApiSupplier::class, 'api_supplier_id');
    }

    public function cardKeys(): HasMany
    {
        return $this->hasMany(CardKey::class, 'product_id');
    }

    public function priceTemplateItems(): HasMany
    {
        return $this->hasMany(PriceTemplateItem::class, 'product_id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'product_id');
    }

    /**
     * 可用卡密数量
     */
    public function availableCardKeyCount(): int
    {
        return $this->cardKeys()->where('status', \App\Enums\CardKeyStatus::Unused)->count();
    }
}
