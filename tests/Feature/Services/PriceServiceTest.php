<?php

declare(strict_types=1);

use App\Enums\PriceMode;
use App\Models\Category;
use App\Models\PriceTemplate;
use App\Models\PriceTemplateItem;
use App\Models\Product;
use App\Models\Station;
use App\Services\PriceService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

// ─── Property 9：价格模板倍数计算正确性 ──────────────────────────────────────

test('Property 9: multiplier price calculation is exact using bcmath', function () {
    $station  = Station::factory()->create(['enforce_min_price' => false]);
    $category = Category::factory()->create(['station_id' => $station->id]);

    for ($i = 0; $i < 100; $i++) {
        $basePrice  = (string) (random_int(1, 100000) / 100);   // 0.01 ~ 1000.00
        $multiplier = (string) (random_int(100, 500) / 100);    // 1.00 ~ 5.00

        $product = Product::factory()->create([
            'category_id' => $category->id,
            'base_price'  => $basePrice,
        ]);

        $template = PriceTemplate::factory()->create([
            'station_id' => $station->id,
            'mode'       => PriceMode::Multiplier,
            'multiplier' => $multiplier,
            'is_default' => true,
        ]);

        $result   = app(PriceService::class)->calculatePrice($station, $product);
        $expected = bcmul($basePrice, $multiplier, 4);

        expect($result)->toBe($expected);

        $template->delete();
        $product->delete();
    }
});

test('Property 9: enforce_min_price prevents price below base', function () {
    $station  = Station::factory()->create(['enforce_min_price' => true]);
    $category = Category::factory()->create(['station_id' => $station->id]);

    for ($i = 0; $i < 50; $i++) {
        $basePrice  = (string) (random_int(100, 10000) / 100);
        $multiplier = '0.5'; // 低于基础价格

        $product = Product::factory()->create([
            'category_id' => $category->id,
            'base_price'  => $basePrice,
        ]);

        $template = PriceTemplate::factory()->create([
            'station_id' => $station->id,
            'mode'       => PriceMode::Multiplier,
            'multiplier' => $multiplier,
            'is_default' => true,
        ]);

        $result = app(PriceService::class)->calculatePrice($station, $product);

        // 结果不应低于基础价格
        expect(bccomp($result, $basePrice, 4))->toBeGreaterThanOrEqual(0);

        $template->delete();
        $product->delete();
    }
});

// ─── Property 10：固定价格优先于倍数价格 ─────────────────────────────────────

test('Property 10: fixed price takes priority over multiplier', function () {
    $station  = Station::factory()->create(['enforce_min_price' => false]);
    $category = Category::factory()->create(['station_id' => $station->id]);

    for ($i = 0; $i < 50; $i++) {
        $basePrice  = (string) (random_int(100, 10000) / 100);
        $fixedPrice = (string) (random_int(50, 5000) / 100);
        $multiplier = '2.0000';

        $product = Product::factory()->create([
            'category_id' => $category->id,
            'base_price'  => $basePrice,
        ]);

        // 创建倍数模板
        $multiplierTemplate = PriceTemplate::factory()->create([
            'station_id' => $station->id,
            'mode'       => PriceMode::Multiplier,
            'multiplier' => $multiplier,
            'is_default' => true,
        ]);

        // 创建固定价格模板
        $fixedTemplate = PriceTemplate::factory()->create([
            'station_id' => $station->id,
            'mode'       => PriceMode::Fixed,
            'multiplier' => '1.0000',
            'is_default' => false,
        ]);

        PriceTemplateItem::create([
            'template_id' => $fixedTemplate->id,
            'product_id'  => $product->id,
            'fixed_price' => $fixedPrice,
        ]);

        $result = app(PriceService::class)->calculatePrice($station, $product);

        // 应返回固定价格，而非倍数计算结果
        expect($result)->toBe($fixedPrice);

        $multiplierTemplate->delete();
        $fixedTemplate->delete();
        $product->delete();
    }
});
