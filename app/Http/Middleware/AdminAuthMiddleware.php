<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * 验证用户已登录且拥有管理员权限（超级管理员 或 分站管理员）
 * 分站管理员：station_id 与当前分站匹配，且 is_super_admin=false
 * 超级管理员：is_super_admin=true
 */
final class AdminAuthMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null) {
            if ($request->expectsJson()) {
                return response()->json(['message' => '未认证，请先登录'], 401);
            }

            return redirect()->route('login');
        }

        // 超级管理员直接放行
        if ($user->is_super_admin) {
            return $next($request);
        }

        // 分站管理员：必须属于当前分站
        $currentStation = app(\App\Models\Station::class);

        if ($user->station_id === $currentStation->id) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => '无权限访问'], 403);
        }

        abort(403, '无权限访问');
    }
}
