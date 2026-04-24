<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\Order;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * 订单创建后触发的 Hook 事件
 */
final class AfterOrderCreated
{
    use Dispatchable;

    public function __construct(
        public readonly Order $order,
    ) {}
}
