<?php

declare(strict_types=1);

namespace App\Http\Controllers\Front;

use App\Enums\ProductType;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Station;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class OrderQueryController extends Controller
{
    public function show(): Response
    {
        return Inertia::render('front/orders/query');
    }

    /**
     * 查询订单（频率限制：每 IP 每分钟 20 次，在路由中配置）
     */
    public function search(Request $request): Response
    {
        $request->validate([
            'order_no' => ['required', 'string', 'max:32'],
        ]);

        $station  = app(Station::class);
        $orderNo  = $request->string('order_no')->trim()->value();

        $order = Order::where('order_no', $orderNo)
            ->where('station_id', $station->id)
            ->with('product:id,name,product_type')
            ->first();

        if ($order === null) {
            return Inertia::render('front/orders/query', [
                'searched'  => true,
                'order_no'  => $orderNo,
                'order'     => null,
                'not_found' => true,
            ]);
        }

        // 卡密内容仅在 Completed 状态下展示
        $deliveryContent = null;
        if (
            $order->product?->product_type === ProductType::CardKey &&
            $order->isCompleted()
        ) {
            $deliveryContent = $order->delivery_content;
        }

        return Inertia::render('front/orders/query', [
            'searched'  => true,
            'order_no'  => $orderNo,
            'not_found' => false,
            'order'     => [
                'order_no'         => $order->order_no,
                'status'           => $order->status->value,
                'status_label'     => $order->status->label(),
                'quantity'         => $order->quantity,
                'total_amount'     => $order->total_amount,
                'created_at'       => $order->created_at->toISOString(),
                'delivery_content' => $deliveryContent,
                'product_name'     => $order->product?->name ?? '未知商品',
            ],
        ]);
    }
}
