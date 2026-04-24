<?php

declare(strict_types=1);

use App\Http\Controllers\Admin\ApiSupplierController;
use App\Http\Controllers\Admin\ArticleController;
use App\Http\Controllers\Admin\CardKeyController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\PriceTemplateController;
use App\Http\Controllers\Admin\PluginController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\StationController;
use App\Http\Controllers\Admin\TicketController;
use App\Http\Controllers\Admin\TicketReplyController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\WithdrawalController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'admin'])->group(function () {

    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // ─── 超级管理员专属 ───────────────────────────────────────────────────────
    Route::middleware(['super_admin'])->group(function () {
        Route::resource('/stations', StationController::class)->except(['show', 'create', 'edit']);
        Route::resource('/products', ProductController::class)->except(['show', 'create', 'edit']);
        Route::resource('/categories', CategoryController::class)->except(['show', 'create', 'edit']);
        Route::resource('/api-suppliers', ApiSupplierController::class)->except(['show', 'create', 'edit']);
        Route::post('/api-suppliers/{apiSupplier}/test', [ApiSupplierController::class, 'test'])->name('api-suppliers.test');
        Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
        Route::patch('/orders/{order}/status', [OrderController::class, 'updateStatus'])->name('orders.update-status');
    });

    // ─── 分站管理员（含超级管理员）────────────────────────────────────────────
    Route::resource('/price-templates', PriceTemplateController::class)->except(['show', 'create', 'edit']);
    Route::resource('/users', UserController::class)->only(['index', 'update']);
    Route::post('/users/{user}/adjust-balance', [UserController::class, 'adjustBalance'])->name('users.adjust-balance');
    Route::resource('/withdrawals', WithdrawalController::class)->only(['index', 'update']);
    Route::get('/tickets', [TicketController::class, 'index'])->name('tickets.index');
    Route::get('/tickets/{ticket}', [TicketController::class, 'show'])->name('tickets.show');
    Route::post('/tickets/{ticket}/replies', [TicketReplyController::class, 'store'])->name('tickets.replies.store');
    Route::patch('/tickets/{ticket}/close', [TicketController::class, 'close'])->name('tickets.close');
    Route::resource('/articles', ArticleController::class)->except(['show', 'create', 'edit']);
    Route::get('/card-keys', [CardKeyController::class, 'index'])->name('card-keys.index');
    Route::post('/card-keys/import', [CardKeyController::class, 'import'])->name('card-keys.import');
    Route::delete('/card-keys/{cardKey}', [CardKeyController::class, 'destroy'])->name('card-keys.destroy');

    // 插件管理（超级管理员）
    Route::get('/plugins', [PluginController::class, 'index'])->name('plugins.index');
    Route::patch('/plugins/{plugin}', [PluginController::class, 'update'])->name('plugins.update');

});
