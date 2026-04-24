<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\BalanceLogType;
use App\Exceptions\InsufficientBalanceException;
use App\Models\BalanceLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class BalanceService
{
    /**
     * 调整用户余额（线程安全，使用悲观锁）
     *
     * @param  string  $amount  正数=增加，负数=减少
     */
    public function adjust(
        User           $user,
        string         $amount,
        BalanceLogType $type,
        string         $description,
        ?int           $relatedId   = null,
        ?string        $relatedType = null,
    ): void {
        DB::transaction(function () use ($user, $amount, $type, $description, $relatedId, $relatedType) {
            // 悲观锁防止并发余额错误
            $locked = User::where('id', $user->id)->lockForUpdate()->first();

            $newBalance = bcadd((string) $locked->balance, $amount, 2);

            if (bccomp($newBalance, '0', 2) < 0) {
                throw new InsufficientBalanceException();
            }

            $locked->balance = $newBalance;
            $locked->save();

            BalanceLog::create([
                'user_id'       => $locked->id,
                'amount'        => $amount,
                'balance_after' => $newBalance,
                'type'          => $type->value,
                'description'   => $description,
                'related_id'    => $relatedId,
                'related_type'  => $relatedType,
                'created_at'    => now(),
            ]);
        });
    }

    /**
     * 冻结余额（提现申请时）
     * 从可用余额转移到冻结余额
     */
    public function freeze(User $user, string $amount): void
    {
        DB::transaction(function () use ($user, $amount) {
            $locked = User::where('id', $user->id)->lockForUpdate()->first();

            if (bccomp((string) $locked->balance, $amount, 2) < 0) {
                throw new InsufficientBalanceException('余额不足，无法申请提现');
            }

            $locked->balance        = bcsub((string) $locked->balance, $amount, 2);
            $locked->frozen_balance = bcadd((string) $locked->frozen_balance, $amount, 2);
            $locked->save();
        });
    }

    /**
     * 解冻余额（提现被拒绝时）
     */
    public function unfreeze(User $user, string $amount): void
    {
        DB::transaction(function () use ($user, $amount) {
            $locked = User::where('id', $user->id)->lockForUpdate()->first();

            $locked->frozen_balance = bcsub((string) $locked->frozen_balance, $amount, 2);
            $locked->balance        = bcadd((string) $locked->balance, $amount, 2);
            $locked->save();
        });
    }

    /**
     * 扣减冻结余额（提现审核通过时）
     */
    public function deductFrozen(User $user, string $amount): void
    {
        DB::transaction(function () use ($user, $amount) {
            $locked = User::where('id', $user->id)->lockForUpdate()->first();

            $locked->frozen_balance = bcsub((string) $locked->frozen_balance, $amount, 2);
            $locked->save();
        });
    }
}
