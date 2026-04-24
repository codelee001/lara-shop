<?php

declare(strict_types=1);

use App\Enums\CardKeyStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\ProductType;
use App\Models\CardKey;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Station;
use App\Models\User;
use App\Services\CardKeyService;
use App\Services\RefundService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

// ─── Property 11：卡密分配数量正确性 ─────────────────────────────────────────

test('Property 11: card key fulfillment assigns correct quantity', function () {
    $station  = Station::factory()->create();
    $category = Category::factory()->create(['station_id' => $station->id]);
    $product  = Product::factory()->create([
        'category_id'  => $category->id,
        'product_type' => ProductType::CardKey,
    ]);
    $user = User::factory()->create(['station_id' => $station->id, 'balance' => '100.00']);

    for ($i = 0; $i < 20; $i++) {
        $stockCount = random_int(5, 20);
        $orderQty   = random_int(1, $stockCount);

        // 创建库存
        $keys = [];
        for ($j = 0; $j < $stockCount; $j++) {
            $keys[] = CardKey::create([
                'product_id' => $product->id,
                'card_key'   => "KEY-{$i}-{$j}-" . uniqid(),
                'status'     => CardKeyStatus::Unused,
            ]);
        }

        $order = Order::create([
            'order_no'       => Order::generateOrderNo(),
            'station_id'     => $station->id,
            'user_id'        => $user->id,
            'product_id'     => $product->id,
            'quantity'       => $orderQty,
            'unit_price'     => '1.0000',
            'total_amount'   => (string) $orderQty,
            'status'         => OrderStatus::Processing,
            'payment_method' => PaymentMethod::Balance,
        ]);

        app(CardKeyService::class)->fulfillOrder($order);

        $order->refresh();

        // 订单状态为 Completed
        expect($order->status)->toBe(OrderStatus::Completed);

        // 发货内容包含正确数量的卡密
        $deliveredKeys = explode("\n", $order->delivery_content);
        expect(count($deliveredKeys))->toBe($orderQty);

        // 未使用卡密减少了 orderQty
        $remainingUnused = CardKey::where('product_id', $product->id)
            ->where('status', CardKeyStatus::Unused)
            ->count();
        expect($remainingUnused)->toBe($stockCount - $orderQty);

        // 清理
        CardKey::where('product_id', $product->id)->delete();
        $order->delete();
    }
});

test('Property 11: insufficient stock marks order as failed', function () {
    $station  = Station::factory()->create();
    $category = Category::factory()->create(['station_id' => $station->id]);
    $product  = Product::factory()->create([
        'category_id'  => $category->id,
        'product_type' => ProductType::CardKey,
    ]);
    $user = User::factory()->create(['station_id' => $station->id, 'balance' => '100.00']);

    // 只有 2 个库存，但订单要 5 个
    CardKey::create(['product_id' => $product->id, 'card_key' => 'KEY-1', 'status' => CardKeyStatus::Unused]);
    CardKey::create(['product_id' => $product->id, 'card_key' => 'KEY-2', 'status' => CardKeyStatus::Unused]);

    $order = Order::create([
        'order_no'       => Order::generateOrderNo(),
        'station_id'     => $station->id,
        'user_id'        => $user->id,
        'product_id'     => $product->id,
        'quantity'       => 5,
        'unit_price'     => '1.0000',
        'total_amount'   => '5.00',
        'status'         => OrderStatus::Processing,
        'payment_method' => PaymentMethod::Balance,
    ]);

    app(CardKeyService::class)->fulfillOrder($order);

    $order->refresh();
    expect($order->status)->toBe(OrderStatus::Failed);
});

// ─── Property 12：卡密导入去重幂等性 ─────────────────────────────────────────

test('Property 12: importing same card keys twice is idempotent', function () {
    $station  = Station::factory()->create();
    $category = Category::factory()->create(['station_id' => $station->id]);
    $product  = Product::factory()->create(['category_id' => $category->id]);

    $keys = array_map(fn ($i) => "CARD-KEY-{$i}", range(1, 50));

    // 第一次导入
    $result1 = app(CardKeyService::class)->batchImport($product->id, $keys);
    expect($result1['imported'])->toBe(50);
    expect($result1['duplicates'])->toBe(0);

    // 第二次导入相同卡密
    $result2 = app(CardKeyService::class)->batchImport($product->id, $keys);
    expect($result2['imported'])->toBe(0);
    expect($result2['duplicates'])->toBe(50);

    // 数据库中只有 50 条
    expect(CardKey::where('product_id', $product->id)->count())->toBe(50);
});
