<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\ApiLog;
use App\Models\ApiSupplier;
use App\Models\Order;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

final class ApiSupplierService
{
    /**
     * 向供应商提交订单
     *
     * @return array{order_id: string}
     * @throws \RuntimeException
     */
    public function submitOrder(ApiSupplier $supplier, Order $order): array
    {
        $params = $order->params ?? [];

        $requestData = [
            'key'      => $supplier->api_key,
            'action'   => 'add',
            'service'  => $order->product->supplier_product_id,
            'link'     => $params['target_url'] ?? $params['post_url'] ?? ($params[array_key_first($params)] ?? ''),
            'quantity' => $order->quantity,
        ];

        $startTime = microtime(true);
        $response  = null;
        $httpStatus = 0;

        try {
            $response = Http::timeout($supplier->timeout_seconds)
                ->retry($supplier->max_retries, 500)
                ->post($supplier->api_url, $requestData);

            $httpStatus = $response->status();
            $duration   = (int) ((microtime(true) - $startTime) * 1000);

            $this->logRequest($supplier, $order, $requestData, $response->json() ?? [], $httpStatus, $duration);

            if (! $response->successful()) {
                throw new \RuntimeException("供应商接口返回 HTTP {$httpStatus}");
            }

            $data = $response->json();

            // 检查余额不足
            if (isset($data['error']) && str_contains(strtolower($data['error'] ?? ''), 'balance')) {
                $supplier->increment('fail_count');
                throw new \RuntimeException('供应商余额不足：' . ($data['error'] ?? ''));
            }

            if (empty($data['order'])) {
                $supplier->increment('fail_count');
                throw new \RuntimeException('供应商返回数据异常：' . json_encode($data));
            }

            // 成功后重置失败计数
            $supplier->update(['fail_count' => 0]);

            return ['order_id' => (string) $data['order']];

        } catch (ConnectionException $e) {
            $duration = (int) ((microtime(true) - $startTime) * 1000);
            $this->logRequest($supplier, $order, $requestData, ['error' => $e->getMessage()], 0, $duration);
            $supplier->increment('fail_count');
            throw new \RuntimeException('供应商连接超时：' . $e->getMessage());
        }
    }

    /**
     * 查询供应商订单状态
     */
    public function queryOrderStatus(ApiSupplier $supplier, string $supplierOrderId): array
    {
        $requestData = [
            'key'    => $supplier->api_key,
            'action' => 'status',
            'order'  => $supplierOrderId,
        ];

        try {
            $response = Http::timeout($supplier->timeout_seconds)
                ->post($supplier->api_url, $requestData);

            if (! $response->successful()) {
                return ['status' => 'unknown'];
            }

            return $response->json() ?? ['status' => 'unknown'];

        } catch (\Throwable $e) {
            Log::warning('查询供应商订单状态失败', [
                'supplier_id' => $supplier->id,
                'order_id'    => $supplierOrderId,
                'error'       => $e->getMessage(),
            ]);
            return ['status' => 'unknown'];
        }
    }

    /**
     * 同步订单状态（定时任务调用）
     */
    public function syncOrderStatus(Order $order): void
    {
        if (empty($order->supplier_order_id)) {
            return;
        }

        $supplier = $order->product->apiSupplier;
        if ($supplier === null) {
            return;
        }

        $data   = $this->queryOrderStatus($supplier, $order->supplier_order_id);
        $status = strtolower($data['status'] ?? 'unknown');

        match(true) {
            in_array($status, ['completed', 'complete', 'success']) => $this->markCompleted($order),
            in_array($status, ['canceled', 'cancelled', 'fail', 'failed', 'error']) => $this->markFailed($order, $data['error'] ?? '供应商标记失败'),
            default => null, // 仍在处理中，不更新
        };
    }

    /**
     * 测试供应商连通性
     */
    public function testConnection(ApiSupplier $supplier): array
    {
        try {
            $response = Http::timeout(10)->post($supplier->api_url, [
                'key'    => $supplier->api_key,
                'action' => 'balance',
            ]);

            return [
                'success'     => $response->successful(),
                'http_status' => $response->status(),
                'response'    => $response->json() ?? $response->body(),
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'error'   => $e->getMessage(),
            ];
        }
    }

    private function markCompleted(Order $order): void
    {
        $order->status       = OrderStatus::Completed;
        $order->completed_at = now();
        $order->save();
    }

    private function markFailed(Order $order, string $reason): void
    {
        $order->status      = OrderStatus::Failed;
        $order->fail_reason = $reason;
        $order->save();

        app(RefundService::class)->refundOrder($order);
    }

    private function logRequest(
        ApiSupplier $supplier,
        Order       $order,
        array       $requestData,
        array       $responseData,
        int         $httpStatus,
        int         $durationMs,
    ): void {
        // 隐藏 API key
        $safeRequest = $requestData;
        unset($safeRequest['key']);

        ApiLog::create([
            'supplier_id'   => $supplier->id,
            'order_id'      => $order->id,
            'method'        => 'POST',
            'url'           => $supplier->api_url,
            'request_data'  => $safeRequest,
            'response_data' => $responseData,
            'http_status'   => $httpStatus,
            'duration_ms'   => $durationMs,
            'created_at'    => now(),
        ]);
    }
}
