<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Category;
use App\Models\Station;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;

final class CategoryService
{
    private const CACHE_TTL = 300;

    /**
     * 获取指定分站的启用分类列表（含商品数量）
     *
     * @return Collection<int, Category>
     */
    public function getActiveCategories(Station $station): Collection
    {
        $cacheKey = "categories:station:{$station->id}";

        return Cache::remember($cacheKey, self::CACHE_TTL, function () use ($station) {
            return Category::where('station_id', $station->id)
                ->where('is_active', true)
                ->withCount(['activeProducts'])
                ->orderBy('sort_order')
                ->get();
        });
    }

    /**
     * 获取分类下的启用商品列表
     */
    public function getProductsByCategory(Category $category, Station $station): Collection
    {
        return $category->activeProducts()
            ->orderBy('sort_order')
            ->get();
    }

    /**
     * 清除分类缓存（修改分类时调用）
     */
    public function clearCache(int $stationId): void
    {
        Cache::forget("categories:station:{$stationId}");
    }
}
