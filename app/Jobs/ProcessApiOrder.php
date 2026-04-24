<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Services\ApiSupplierService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

final class ProcessApiOrder implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries   = 3;
    public int $timeout = 60;

    public function __construct(
        private readonly Order $order,
    ) {}

    public function handle(ApiSupplierService $supplierService): void
    {
        // 重新加载订单，防止状态已变更
        $order = $this->order->fresh();

        if ($order === null || $order->status !== OrderStatus::Processing) {
            return;
        }

        $supplier = $order->product->apiSupplier;

        if ($supplier === null) {
            $order->status      = OrderStatus::Failed;
            $order->fail_reason = '商品未配置 API 供应商';
            $order->save();
            return;
        }

        try {
            $result = $supplierService->submitOrder($supplier, $order);

            $order->supplier_order_id = $result['order_id'];
            $order->save();

            Log::info('API 订单提交成功', [
                'order_no'          => $order->order_no,
                'supplier_order_id' => $result['order_id'],
            ]);

        } catch (\Throwable $e) {
            $order->status      = OrderStatus::Failed;
            $order->fail_reason = $e->getMessage();
            $order->save();

            // 检查是否触发告警阈值
            $supplier->refresh();
            if ($supplier->hasReachedFailThreshold()) {
                SendSupplierAlertNotification::dispatch($supplier);
            }

            Log::error('API 订单提交失败', [
                'order_no' => $order->order_no,
                'error'    => $e->getMessage(),
            ]);

            // 触发退款
            app(\App\Services\RefundService::class)->refundOrder($order);
        }
    }

    public function failed(\Throwable $exception): void
    {
        Log::error('ProcessApiOrder Job 最终失败', [
            'order_no' => $this->order->order_no,
            'error'    => $exception->getMessage(),
        ]);
    }
}
