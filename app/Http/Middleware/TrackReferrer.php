<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * 推广链接追踪中间件
 * 从 URL 参数 ?ref=xxx 提取推广者 ID，存入 Session
 * 用户注册时 CreateNewUser 会读取此 Session
 */
final class TrackReferrer
{
    public function handle(Request $request, Closure $next): Response
    {
        $ref = $request->query('ref');

        if ($ref && ! session()->has('referrer_id')) {
            $referrerId = $this->decodeReferrerId($ref);

            if ($referrerId && User::where('id', $referrerId)->exists()) {
                session(['referrer_id' => $referrerId]);
            }
        }

        return $next($request);
    }

    /**
     * 解码推广码（base64 编码的用户 ID）
     */
    private function decodeReferrerId(string $ref): ?int
    {
        $decoded = base64_decode($ref, strict: true);

        if ($decoded === false) {
            return null;
        }

        $id = (int) $decoded;

        return $id > 0 ? $id : null;
    }
}
