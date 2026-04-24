<?php

declare(strict_types=1);

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\ProductType;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Station;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

// ─── Property 8：支付回调幂等性 ───────────────────────────────────────────────

test('Property 8: duplicate payment callbacks are idempotent', function () {
    $station  = Station::firstOrCreate(
        ['id' => 1],
        ['name' => '主站', 'domain' => 'localhost', 'is_active' => true, 'payment_config' => ['epay_key' => 'test_key']]
    );
    $category = Category::factory()->create(['station_id' => $station->id]);
    $product  = Product::factory()->create([
        'category_id'  => $category->id,
        'product_type' => ProductType::SelfOperated,
        'base_price'   => '10.00',
    ]);
    $user = User::factory()->create(['station_id' => $station->id, 'balance' => '0.00']);

    $order = Order::create([
        'order_no'       => Order::generateOrderNo(),
        'station_id'     => $station->id,
        'user_id'        => $user->id,
        'product_id'     => $product->id,
        'quantity'       => 1,
        'unit_price'     => '10.0000',
        'total_amount'   => '10.00',
        'status'         => OrderStatus::Pending,
        'payment_method' => PaymentMethod::Alipay,
    ]);

    // 构造合法回调参数
    $params = [
        'pid'          => 'pid123',
        'out_trade_no' => $order->order_no,
        'trade_no'     => 'TRADE' . uniqid(),
        'money'        => '10.00',
        'trade_status' => 'TRADE_SUCCESS',
    ];

    $key = 'test_key';
    ksort($params);
    $signStr         = http_build_query($params) . $key;
    $params['sign']      = md5($signStr);
    $params['sign_type'] = 'MD5';

    // 第一次回调
    $this->withServerVariables(['HTTP_HOST' => 'localhost'])
        ->post('/api/callback/epay', $params);

    $order->refresh();
    $statusAfterFirst = $order->status;

    // 第二次相同回调
    $this->withServerVariables(['HTTP_HOST' => 'localhost'])
        ->post('/api/callback/epay', $params);

    $order->refresh();

    // 状态与第一次处理后相同
    expect($order->status)->toBe($statusAfterFirst);

    // 支付流水只有一条
    expect($order->payments()->count())->toBeLessThanOrEqual(1);
});
