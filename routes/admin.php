<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| 管理后台路由
|--------------------------------------------------------------------------
| 前缀：/admin（由 bootstrap/app.php 中的 withRouting then 回调注册）
| 中间件：web（已在 bootstrap/app.php 中设置）
|
| 所有路由需要 auth + admin 中间件保护
| 超级管理员专属路由额外需要 super_admin 中间件
*/

Route::middleware(['auth', 'admin'])->group(function () {

    // 管理后台首页（统计面板）—— 后续任务 28 实现
    Route::get('/', function () {
        return inertia('admin/dashboard');
    })->name('dashboard');

});
