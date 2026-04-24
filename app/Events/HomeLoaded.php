<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\Station;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * 首页加载时触发的 Hook 事件
 */
final class HomeLoaded
{
    use Dispatchable;

    public function __construct(
        public readonly Station $station,
    ) {}
}
