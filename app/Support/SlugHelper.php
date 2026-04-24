<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Str;

final class SlugHelper
{
    /**
     * 生成 SEO 友好的 slug
     * 中文标题使用 UUID 保证唯一性，英文标题转为 kebab-case
     */
    public static function generate(string $title, ?int $stationId = null): string
    {
        // 尝试转为 ASCII（英文标题）
        $ascii = Str::ascii($title);

        if ($ascii !== $title && mb_strlen($ascii) < mb_strlen($title) * 0.5) {
            // 大量中文字符，使用 UUID
            return (string) Str::uuid();
        }

        $slug = Str::slug($ascii);

        if (empty($slug)) {
            return (string) Str::uuid();
        }

        return $slug;
    }

    /**
     * 确保 slug 在分站内唯一（追加随机后缀）
     */
    public static function unique(string $slug, int $stationId, ?int $excludeId = null): string
    {
        $original = $slug;
        $counter  = 1;

        while (true) {
            $query = \App\Models\Article::where('station_id', $stationId)->where('slug', $slug);

            if ($excludeId) {
                $query->where('id', '!=', $excludeId);
            }

            if (! $query->exists()) {
                return $slug;
            }

            $slug = $original . '-' . $counter++;
        }
    }
}
