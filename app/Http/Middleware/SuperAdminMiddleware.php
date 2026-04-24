<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * 仅允许超级管理员（is_super_admin=true）访问
 */
final class SuperAdminMiddleware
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

        if (! $user->is_super_admin) {
            if ($request->expectsJson()) {
                return response()->json(['message' => '需要超级管理员权限'], 403);
            }

            abort(403, '需要超级管理员权限');
        }

        return $next($request);
    }
}
