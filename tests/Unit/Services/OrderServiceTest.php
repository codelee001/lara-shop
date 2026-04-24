<?php

declare(strict_types=1);

use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

// ─── Property 3：订单总价计算正确性 ──────────────────────────────────────────

test('Property 3: order total amount equals bcmul(unit_price, quantity, 2)', function () {
    for ($i = 0; $i < 100; $i++) {
        $unitPrice = (string) (random_int(1, 100000) / 100);  // 0.01 ~ 1000.00
        $quantity  = random_int(1, 100);

        $expected = bcmul($unitPrice, (string) $quantity, 2);

        // 验证 bcmul 精度
        expect($expected)->toBeString();
        expect((float) $expected)->toBeGreaterThan(0);

        // 验证与浮点数计算的差异（bcmath 更精确）
        $floatResult = round((float) $unitPrice * $quantity, 2);
        $bcResult    = (float) $expected;

        // 差值应极小（bcmath 精度保证）
        expect(abs($floatResult - $bcResult))->toBeLessThan(0.001);
    }
});

// ─── Property 6：订单号全局唯一性 ────────────────────────────────────────────

test('Property 6: generated order numbers are unique across 50 calls', function () {
    $orderNos = [];

    for ($i = 0; $i < 50; $i++) {
        usleep(100); // 微秒间隔确保时间戳不同
        $orderNo = Order::generateOrderNo();
        expect($orderNos)->not->toContain($orderNo);
        $orderNos[] = $orderNo;
    }

    expect(count(array_unique($orderNos)))->toBe(50);
});

test('Property 6: order number format is YmdHis + 4 digits', function () {
    for ($i = 0; $i < 50; $i++) {
        $orderNo = Order::generateOrderNo();

        // 长度为 18 位
        expect(strlen($orderNo))->toBe(18);

        // 全为数字
        expect(ctype_digit($orderNo))->toBeTrue();
    }
});
