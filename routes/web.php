<?php

declare(strict_types=1);

use App\Http\Controllers\Front\ArticleController;
use App\Http\Controllers\Front\CheckinController;
use App\Http\Controllers\Front\GuestOrderController;
use App\Http\Controllers\Front\HomeController;
use App\Http\Controllers\Front\OrderController;
use App\Http\Controllers\Front\OrderQueryController;
use App\Http\Controllers\Front\PaymentCallbackController;
use App\Http\Controllers\Front\ProductController;
use App\Http\Controllers\Front\PromotionController;
use App\Http\Controllers\Front\RechargeController;
use App\Http\Controllers\Front\SitemapController;
use App\Http\Controllers\Front\TicketController;
use App\Http\Controllers\Front\TicketReplyController;
use App\Http\Controllers\Front\UserBalanceController;
use App\Http\Controllers\Front\UserOrderController;
use App\Http\Controllers\Front\WithdrawalController;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Features;

// ─── 前台路由（受 TenantMiddleware 保护，已在 bootstrap/app.php 全局注册）────

// 首页
Route::get('/', [HomeController::class, 'index'])->name('home');

// 商品详情
Route::get('/products/{product}', [ProductController::class, 'show'])->name('products.show');

// 游客下单（无需登录）
Route::post('/guest/orders/{product}', [GuestOrderController::class, 'store'])
    ->name('guest.orders.store');

// 游客订单查询（频率限制：每 IP 每分钟 20 次）
Route::get('/orders/query', [OrderQueryController::class, 'show'])->name('orders.query');
Route::post('/orders/query', [OrderQueryController::class, 'search'])
    ->middleware('throttle:20,1')
    ->name('orders.query.search');

// 文章详情
Route::get('/articles/{slug}', [ArticleController::class, 'show'])->name('articles.show');

// Sitemap
Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');

// 支付回调（排除 CSRF，服务器间通信）
Route::post('/api/callback/{channel}', [PaymentCallbackController::class, 'handle'])
    ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class])
    ->name('payment.callback');

Route::get('/api/callback/{channel}/return', [PaymentCallbackController::class, 'returnUrl'])
    ->name('payment.return');

// 认证相关（Fortify 注册页面入口）
Route::inertia('/register', 'auth/register', [
    'canRegister' => Features::enabled(Features::registration()),
])->name('register.page')->middleware('guest');

// 已登录用户路由
Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'dashboard')->name('dashboard');

    // 订单
    Route::post('/orders/{product}', [OrderController::class, 'store'])->name('orders.store');
    Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::get('/orders/{order}/payment', [OrderController::class, 'payment'])->name('orders.payment');

    // 工单
    Route::get('/tickets', [TicketController::class, 'index'])->name('tickets.index');
    Route::post('/tickets', [TicketController::class, 'store'])->name('tickets.store');
    Route::get('/tickets/create', fn () => inertia('front/tickets/create'))->name('tickets.create');
    Route::get('/tickets/{ticket}', [TicketController::class, 'show'])->name('tickets.show');
    Route::post('/tickets/{ticket}/replies', [TicketReplyController::class, 'store'])->name('tickets.replies.store');

    // 余额充值
    Route::post('/user/recharge', [RechargeController::class, 'store'])->name('user.recharge');
    Route::get('/user/orders', [UserOrderController::class, 'index'])->name('user.orders');
    Route::get('/user/balance', [UserBalanceController::class, 'index'])->name('user.balance');
    Route::post('/user/checkin', [CheckinController::class, 'store'])->name('user.checkin');
    Route::get('/user/promotions', [PromotionController::class, 'index'])->name('user.promotions');
    Route::get('/user/withdraw', [WithdrawalController::class, 'index'])->name('user.withdraw');
    Route::post('/user/withdraw', [WithdrawalController::class, 'store'])->name('user.withdraw.store');
});

require __DIR__.'/settings.php';
