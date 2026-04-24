<?php

declare(strict_types=1);

use App\Enums\BalanceLogType;
use App\Exceptions\InsufficientBalanceException;
use App\Models\User;
use App\Services\BalanceService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

// ─── Property 4：余额支付原子性 ───────────────────────────────────────────────

test('Property 4: balance adjust is atomic - balance decreases and log is created', function () {
    for ($i = 0; $i < 100; $i++) {
        $initialBalance = (string) (random_int(100, 10000) / 100);
        $deductAmount   = '-' . (string) (random_int(1, (int) ((float) $initialBalance * 100 - 1)) / 100);

        $user = User::factory()->create(['balance' => $initialBalance]);

        app(BalanceService::class)->adjust(
            user:        $user,
            amount:      $deductAmount,
            type:        BalanceLogType::Consume,
            description: '测试消费',
        );

        $user->refresh();

        $expectedBalance = bcadd($initialBalance, $deductAmount, 2);

        // 余额精确减少
        expect($user->balance)->toBe($expectedBalance);

        // 日志记录存在
        expect($user->balanceLogs()->count())->toBe(1);

        $log = $user->balanceLogs()->first();
        // 使用 bccomp 比较精度，避免 '0.8' vs '0.80' 的字符串差异
        expect(bccomp((string) $log->amount, $deductAmount, 2))->toBe(0);
        expect(bccomp((string) $log->balance_after, $expectedBalance, 2))->toBe(0);
        expect($log->type->value)->toBe(BalanceLogType::Consume->value);

        $user->delete();
    }
});

// ─── Property 5：余额不足时拒绝下单 ──────────────────────────────────────────

test('Property 5: insufficient balance throws exception and balance unchanged', function () {
    for ($i = 0; $i < 100; $i++) {
        $balance = (string) (random_int(1, 100) / 100);  // 0.01 ~ 1.00
        $amount  = '-' . (string) (random_int(101, 200) / 100);  // 超过余额

        $user = User::factory()->create(['balance' => $balance]);

        expect(fn () => app(BalanceService::class)->adjust(
            user:        $user,
            amount:      $amount,
            type:        BalanceLogType::Consume,
            description: '测试',
        ))->toThrow(InsufficientBalanceException::class);

        $user->refresh();

        // 余额不变（用 bccomp 比较）
        expect(bccomp((string) $user->balance, $balance, 2))->toBe(0);

        // 无日志记录
        expect($user->balanceLogs()->count())->toBe(0);

        $user->delete();
    }
});
