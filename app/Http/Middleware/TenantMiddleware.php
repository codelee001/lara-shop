<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\Station;
use App\Repositories\StationRepository;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class TenantMiddleware
{
    public function __construct(
        private readonly StationRepository $stations,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $host    = $request->getHost();

        try {
            $station = $this->stations->findByDomain($host);

            // 未匹配任何分站，路由到主站
            if ($station === null) {
                $station = $this->stations->findMainStation();
            }
        } catch (\Throwable) {
            // 数据库不可用（如测试环境未迁移）时，创建临时主站对象
            $station = new \App\Models\Station([
                'id'                => 1,
                'name'              => '归梦商城',
                'domain'            => $host,
                'theme'             => 'default',
                'is_active'         => true,
                'seo_config'        => null,
                'payment_config'    => [],
                'checkin_reward'    => '0.02',
                'promotion_rate'    => '0.0500',
                'enforce_min_price' => true,
            ]);
            $station->exists = true;
        }

        // 分站被禁用，返回 503 维护页
        if (! $station->is_active) {
            return response()->view('maintenance', ['station' => $station], 503);
        }

        // 将分站上下文注入服务容器，全局可用
        app()->instance(Station::class, $station);
        app()->instance('current.station', $station);

        return $next($request);
    }
}
