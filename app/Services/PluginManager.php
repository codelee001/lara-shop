<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\PluginExecutionException;
use App\Models\Plugin;
use App\Plugins\AbstractPlugin;
use Illuminate\Support\Facades\Log;

final class PluginManager
{
    /** @var array<string, AbstractPlugin> */
    private array $loaded = [];

    /**
     * 启动所有已启用的插件
     */
    public function boot(): void
    {
        Plugin::where('is_active', true)->each(function (Plugin $plugin) {
            $this->loadPlugin($plugin);
        });
    }

    private function loadPlugin(Plugin $plugin): void
    {
        try {
            if (! class_exists($plugin->class_name)) {
                Log::warning("插件类不存在：{$plugin->class_name}");
                return;
            }

            /** @var AbstractPlugin $instance */
            $instance = app($plugin->class_name);
            $instance->register();
            $this->loaded[$plugin->name] = $instance;

        } catch (\Throwable $e) {
            // 插件加载失败不影响主流程
            Log::error("插件加载失败：{$plugin->name}", [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
        }
    }

    /**
     * 安全执行插件方法（异常隔离）
     */
    public function safeExecute(callable $callback): void
    {
        try {
            $callback();
        } catch (\Throwable $e) {
            Log::error('插件执行异常', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            // 不重新抛出，继续主流程
        }
    }

    public function getLoaded(): array
    {
        return $this->loaded;
    }
}
