<?php

declare(strict_types=1);

use App\Jobs\SyncApiOrderStatus;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// ─── 定时任务 ────────────────────────────────────────────────────────────────

// 每 5 分钟同步 API 对接订单状态
Schedule::job(new SyncApiOrderStatus())->everyFiveMinutes()->name('sync-api-order-status');
