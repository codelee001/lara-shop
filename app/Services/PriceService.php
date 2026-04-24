<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\PriceMode;
use App\Models\Product;
use App\Models\Station;
use Illuminate\Support\Facades\Cache;

final class PriceService
{
    private const CACHE_TTL = 300;

    /**
     * 获取指定分站的商品售价
     * 优先级：固定价格 > 倍数价格 > 全局基础价格
     *
     * 使用 bcmath 保证精度，返回字符串
     */
    public function getStationPrice(Station $station, Product $product): string
    {
        $cacheKey = "station_price:{$station->id}:{$product->id}";

        return Cache::remember($cacheKey, self::CACHE_TTL, function () use ($station, $product) {
            return $this->calculatePrice($station, $product);
        });
    }

    /**
     * 计算价格（不走缓存，供内部调用）
     */
    public function calculatePrice(Station $station, Product $product): string
    {
        // 1. 查找固定价格模板项（优先级最高）
        $fixedItem = $station->priceTemplates()
            ->where('mode', PriceMode::Fixed->value)
            ->join('gm_price_template_items', 'gm_price_templates.id', '=', 'gm_price_template_items.template_id')
            ->where('gm_price_template_items.product_id', $product->id)
            ->value('gm_price_template_items.fixed_price');

        if ($fixedItem !== null) {
            return (string) $fixedItem;
        }

        // 2. 查找默认倍数模板
        $multiplierTemplate = $station->priceTemplates()
            ->where('mode', PriceMode::Multiplier->value)
            ->where('is_default', true)
            ->first();

        if ($multiplierTemplate !== null) {
            $price = bcmul(
                (string) $product->base_price,
                (string) $multiplierTemplate->multiplier,
                4
            );

            // 最低价格保护
            if ($station->enforce_min_price) {
                if (bccomp($price, (string) $product->base_price, 4) < 0) {
                    $price = (string) $product->base_price;
                }
            }

            return $price;
        }

        // 3. 无模板，使用全局基础价格
        return (string) $product->base_price;
    }

    /**
     * 清除指定分站+商品的价格缓存
     */
    public function clearCache(int $stationId, int $productId): void
    {
        Cache::forget("station_price:{$stationId}:{$productId}");
    }

    /**
     * 清除指定分站所有商品的价格缓存（修改价格模板时调用）
     */
    public function clearStationCache(int $stationId): void
    {
        // Laravel Cache 不支持通配符删除，使用 tags 或逐个清除
        // 生产环境建议使用 Redis tags
        Cache::flush(); // 开发环境简化处理
    }
}
