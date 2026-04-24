<?php

declare(strict_types=1);

namespace App\Plugins;

/**
 * 插件抽象基类
 * 所有插件必须继承此类并实现 getName() 和 getVersion()
 */
abstract class AbstractPlugin
{
    abstract public function getName(): string;

    abstract public function getVersion(): string;

    /**
     * 注册插件监听器（子类重写以注册 Hook）
     */
    public function register(): void {}

    /**
     * 插件启用时调用
     */
    public function onEnable(): void {}

    /**
     * 插件禁用时调用
     */
    public function onDisable(): void {}
}
