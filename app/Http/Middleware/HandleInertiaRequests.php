<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\Station;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        // 安全获取当前分站（TenantMiddleware 已注入，若未注入则为 null）
        $station = app()->bound(Station::class) ? app(Station::class) : null;

        $user = $request->user();

        return [
            ...parent::share($request),
            'name'        => config('app.name'),
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',

            // 当前分站信息（前端全局可用）
            'station' => $station ? [
                'id'         => $station->id,
                'name'       => $station->name,
                'theme'      => $station->theme,
                'seo_config' => $station->seo_config,
            ] : null,

            // 认证用户信息
            'auth' => [
                'user' => $user ? [
                    'id'             => $user->id,
                    'name'           => $user->name,
                    'email'          => $user->email,
                    'balance'        => $user->balance,
                    'is_super_admin' => $user->is_super_admin,
                ] : null,
            ],

            // Flash 消息
            'flash' => [
                'success' => $request->session()->get('success'),
                'error'   => $request->session()->get('error'),
            ],
        ];
    }
}
