<?php

declare(strict_types=1);

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\ProductType;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Promotion;
use App\Models\Station;
use App\Models\User;
use App\Services\PromotionService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

// ─── Property 13：推广奖励计算正确性 ─────────────────────────────────────────

test('Property 13: promotion reward equals bcmul(amount, rate, 2)', function () {
    for ($i = 0; $i < 100; $i++) {
        $orderAmount   = (string) (random_int(100, 100000) / 100);
        $promotionRate = (string) (random_int(1, 20) / 100);  // 1% ~ 20%

        $expected = bcmul($orderAmount, $promotionRate, 2);
        $result   = app(PromotionService::class)->calculateReward($orderAmount, $promotionRate);

        expect($result)->toBe($expected);
    }
});

test('Property 13: zero promotion rate records relationship but no reward', function () {
    $station  = Station::factory()->create(['promotion_rate' => '0.0000']);
    $category = Category::factory()->create(['station_id' => $station->id]);
    $product  = Product::factory()->create([
        'category_id'  => $category->id,
        'product_type' => ProductType::SelfOperated,
        'base_price'   => '10.00',
    ]);

    $referrer = User::factory()->create(['station_id' => $station->id, 'balance' => '0.00']);
    $referee  = User::factory()->create([
        'station_id'  => $station->id,
        'referrer_id' => $referrer->id,
        'balance'     => '0.00',
    ]);

    $order = Order::create([
        'order_no'       => Order::generateOrderNo(),
        'station_id'     => $station->id,
        'user_id'        => $referee->id,
        'product_id'     => $product->id,
        'quantity'       => 1,
        'unit_price'     => '10.0000',
        'total_amount'   => '10.00',
        'status'         => OrderStatus::Processing,
        'payment_method' => PaymentMethod::Balance,
    ]);

    app(PromotionService::class)->handleOrderPromotion($order);

    // 推广关系记录存在
    expect(Promotion::where('referrer_id', $referrer->id)->count())->toBe(1);

    // 推广者余额不变（奖励为 0）
    $referrer->refresh();
    expect($referrer->balance)->toBe('0.00');

    // 奖励金额为 0
    $promotion = Promotion::where('referrer_id', $referrer->id)->first();
    expect($promotion->reward_amount)->toBe('0.00');
});
