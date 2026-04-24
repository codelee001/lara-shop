<?php

declare(strict_types=1);

namespace Plugins;

use App\Events\BeforeOrderSubmit;
use App\Plugins\AbstractPlugin;
use Illuminate\Support\Facades\Event;

/**
 * 示例插件：折扣插件
 * 演示如何通过 Hook 修改订单数据
 */
final class DiscountPlugin extends AbstractPlugin
{
    public function getName(): string
    {
        return 'DiscountPlugin';
    }

    public function getVersion(): string
    {
        return '1.0.0';
    }

    public function register(): void
    {
        // 监听订单提交前事件
        Event::listen(BeforeOrderSubmit::class, function (BeforeOrderSubmit $event) {
            // 示例：特定商品打折（实际逻辑由插件配置决定）
            // $event->reject('当前商品不可购买');
        });
    }
}
