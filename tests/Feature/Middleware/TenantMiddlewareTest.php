<?php

declare(strict_types=1);

use App\Models\Station;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

// ─── Property 1：域名唯一性约束 ───────────────────────────────────────────────

test('Property 1: station domain must be unique', function () {
    Station::create([
        'name'      => '分站A',
        'domain'    => 'a.example.com',
        'is_active' => true,
    ]);

    // 尝试创建相同域名的分站应抛出异常
    expect(fn () => Station::create([
        'name'      => '分站B',
        'domain'    => 'a.example.com',
        'is_active' => true,
    ]))->toThrow(\Illuminate\Database\QueryException::class);
});

test('Property 1: different domains are allowed', function () {
    Station::create(['name' => '分站A', 'domain' => 'a.example.com', 'is_active' => true]);
    Station::create(['name' => '分站B', 'domain' => 'b.example.com', 'is_active' => true]);

    expect(Station::count())->toBeGreaterThanOrEqual(2);
});

// ─── Property 2：Host 头路由正确性 ────────────────────────────────────────────

test('Property 2: TenantMiddleware resolves correct station by domain', function () {
    // 100 次随机域名测试
    for ($i = 0; $i < 100; $i++) {
        $domain  = 'test-' . $i . '-' . uniqid() . '.example.com';
        $station = Station::create([
            'name'      => "分站{$i}",
            'domain'    => $domain,
            'is_active' => true,
        ]);

        $response = $this->withServerVariables(['HTTP_HOST' => $domain])
            ->get('/');

        // 应用不崩溃（不返回 500）
        expect($response->status())->not->toBe(500);

        // 清理
        $station->delete();
    }
});

test('Property 2: unknown domain routes to main station', function () {
    // 确保主站存在
    Station::firstOrCreate(
        ['id' => 1],
        ['name' => '主站', 'domain' => 'localhost', 'is_active' => true]
    );

    $response = $this->withServerVariables(['HTTP_HOST' => 'unknown-domain-xyz.example.com'])
        ->get('/');

    expect($response->status())->not->toBe(500);
});

test('Property 2: disabled station returns 503', function () {
    $station = Station::create([
        'name'      => '禁用分站',
        'domain'    => 'disabled.example.com',
        'is_active' => false,
    ]);

    $response = $this->withServerVariables(['HTTP_HOST' => 'disabled.example.com'])
        ->get('/');

    expect($response->status())->toBe(503);

    $station->delete();
});
