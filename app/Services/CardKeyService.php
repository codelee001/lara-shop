<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\CardKeyStatus;
use App\Enums\OrderStatus;
use App\Models\CardKey;
use App\Models\Order;
use Illuminate\Support\Facades\DB;

final class CardKeyService
{
    public function __construct(
        private readonly RefundService $refundService,
    ) {}

    /**
     * 为订单分配卡密（原子操作，悲观锁防并发超卖）
     */
    public function fulfillOrder(Order $order): void
    {
        DB::transaction(function () use ($order) {
            // SELECT ... FOR UPDATE 悲观锁
            $keys = CardKey::where('product_id', $order->product_id)
                ->where('status', CardKeyStatus::Unused)
                ->lockForUpdate()
                ->limit($order->quantity)
                ->get();

            if ($keys->count() < $order->quantity) {
                $order->status      = OrderStatus::Failed;
                $order->fail_reason = '卡密库存不足，已自动退款';
                $order->save();

                $this->refundService->refundOrder($order);
                return;
            }

            $keyContents = $keys->pluck('card_key')->implode("\n");

            CardKey::whereIn('id', $keys->pluck('id'))->update([
                'status'   => CardKeyStatus::Used->value,
                'order_id' => $order->id,
                'used_at'  => now(),
            ]);

            $order->delivery_content = $keyContents;
            $order->status           = OrderStatus::Completed;
            $order->completed_at     = now();
            $order->save();
        });
    }

    /**
     * 批量导入卡密（跳过重复项）
     *
     * @param  string[]  $keys
     * @return array{imported: int, duplicates: int}
     */
    public function batchImport(int $productId, array $keys): array
    {
        // 过滤空行
        $keys = array_filter(array_map('trim', $keys), fn ($k) => $k !== '');
        $keys = array_values(array_unique($keys));

        if (empty($keys)) {
            return ['imported' => 0, 'duplicates' => 0];
        }

        // 查找已存在的卡密
        $existing = CardKey::where('product_id', $productId)
            ->whereIn('card_key', $keys)
            ->pluck('card_key')
            ->toArray();

        $newKeys    = array_values(array_diff($keys, $existing));
        $duplicates = count($existing);

        if (! empty($newKeys)) {
            $now     = now();
            $records = array_map(fn (string $key) => [
                'product_id' => $productId,
                'card_key'   => $key,
                'status'     => CardKeyStatus::Unused->value,
                'created_at' => $now,
                'updated_at' => $now,
            ], $newKeys);

            // 分批插入，避免超大 SQL
            foreach (array_chunk($records, 500) as $chunk) {
                CardKey::insert($chunk);
            }
        }

        return [
            'imported'   => count($newKeys),
            'duplicates' => $duplicates,
        ];
    }
}
