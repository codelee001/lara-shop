<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Enums\OrderStatus;
use App\Enums\ProductType;
use App\Models\Order;
use App\Services\ApiSupplierService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

final class SyncApiOrderStatus implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 300;

    public function handle(ApiSupplierService $supplierService): void
    {
        $count = 0;

        Order::where('status', OrderStatus::Processing)
            ->whereHas('product', fn ($q) => $q->where('product_type', ProductType::ApiConnected->value))
            ->whereNotNull('supplier_order_id')
            ->chunk(100, function ($orders) use ($supplierService, &$count) {
                foreach ($orders as $order) {
                    try {
                        $supplierService->syncOrderStatus($order);
                        $count++;
                    } catch (\Throwable $e) {
                        Log::warning('同步订单状态失败', [
                            'order_no' => $order->order_no,
                            'error'    => $e->getMessage(),
                        ]);
                    }
                }
            });

        Log::info("SyncApiOrderStatus 完成，共同步 {$count} 个订单");
    }
}
