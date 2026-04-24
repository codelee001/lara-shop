<?php

declare(strict_types=1);

namespace App\Providers;

use App\Exceptions\BusinessException;
use App\Exceptions\InvalidPaymentSignatureException;
use App\Exceptions\PluginExecutionException;
use App\Events\AfterPaymentSuccess;
use App\Listeners\HandlePromotionOnPayment;
use App\Services\PluginManager;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Event;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureExceptions();
        $this->configureEvents();
        $this->bootPlugins();
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }

    /**
     * 配置全局异常处理
     */
    protected function configureExceptions(): void
    {
        // 业务异常 → 422 JSON 或重定向
        app('Illuminate\Contracts\Debug\ExceptionHandler')->renderable(
            function (BusinessException $e, Request $request) {
                if ($request->expectsJson()) {
                    return response()->json(['message' => $e->getMessage()], 422);
                }
                return back()->withErrors(['message' => $e->getMessage()]);
            }
        );

        // 支付签名无效 → 记录安全日志
        app('Illuminate\Contracts\Debug\ExceptionHandler')->renderable(
            function (InvalidPaymentSignatureException $e, Request $request) {
                Log::channel('security')->warning('支付签名验证失败', [
                    'ip'     => $request->ip(),
                    'url'    => $request->fullUrl(),
                    'params' => $request->except(['sign', 'key']),
                ]);
                return response('fail', 400);
            }
        );

        // 插件异常 → 记录日志，不影响主流程
        app('Illuminate\Contracts\Debug\ExceptionHandler')->renderable(
            function (PluginExecutionException $e) {
                Log::error('插件执行异常', [
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                ]);
                // 返回 null 继续主流程
            }
        );
    }

    /**
     * 启动插件系统
     */
    protected function bootPlugins(): void
    {
        try {
            app(PluginManager::class)->boot();
        } catch (\Throwable $e) {
            Log::error('插件系统启动失败', ['error' => $e->getMessage()]);
        }
    }

    /**
     * 注册事件监听器
     */
    protected function configureEvents(): void
    {
        Event::listen(AfterPaymentSuccess::class, HandlePromotionOnPayment::class);
    }
}

