<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\User;

final class PromotionHelper
{
    /**
     * 生成推广链接
     *
     * @param  User   $user     推广者
     * @param  string $baseUrl  基础 URL（默认当前站点）
     */
    public static function generateLink(User $user, string $baseUrl = ''): string
    {
        $ref = base64_encode((string) $user->id);

        $base = $baseUrl ?: url('/');

        return rtrim($base, '/') . '?ref=' . $ref;
    }

    /**
     * 从推广码解码用户 ID
     */
    public static function decodeRef(string $ref): ?int
    {
        $decoded = base64_decode($ref, strict: true);

        if ($decoded === false) {
            return null;
        }

        $id = (int) $decoded;

        return $id > 0 ? $id : null;
    }
}
