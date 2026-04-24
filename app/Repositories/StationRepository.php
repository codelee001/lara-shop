<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Station;
use Illuminate\Support\Facades\Cache;

final class StationRepository
{
    /**
     * 缓存 TTL（秒）
     */
    private const CACHE_TTL = 300;

    /**
     * 根据域名查找分站，带缓存（缓存 ID，不缓存对象）
     */
    public function findByDomain(string $domain): ?Station
    {
        $cacheKey = "station:domain:{$domain}";

        $stationId = Cache::remember($cacheKey, self::CACHE_TTL, function () use ($domain) {
            return Station::where('domain', $domain)->value('id');
        });

        if ($stationId === null) {
            return null;
        }

        return Station::find($stationId);
    }

    /**
     * 获取主站（id=1）
     */
    public function findMainStation(): Station
    {
        $stationId = Cache::remember('station:main:id', self::CACHE_TTL, function () {
            return Station::orderBy('id')->value('id') ?? 1;
        });

        return Station::findOrFail($stationId);
    }

    /**
     * 清除指定域名的缓存（修改分站配置时调用）
     */
    public function clearDomainCache(string $domain): void
    {
        Cache::forget("station:domain:{$domain}");
    }

    /**
     * 清除主站缓存
     */
    public function clearMainStationCache(): void
    {
        Cache::forget('station:main');
    }
}
