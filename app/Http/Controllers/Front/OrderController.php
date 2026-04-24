<?php

declare(strict_types=1);

namespace App\Http\Controllers\Front;

use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Http\Requests\CreateOrderRequest;
use App\Models\Order;
use App\Models\Product;
use App\Models\Station;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class OrderController extends Controller
{
    public function __construct(
        private readonly OrderService $orderService,
    ) {}

    /**
     * 创建订单（登录用户）
     */
    public function store(CreateOrderRequest $request, Product $product): RedirectResponse
    {
        $station = app(Station::class);
        $user    = $request->user();

        $order = $this->orderService->createOrder(
            station:       $station,
            product:       $product,
            quantity:      $request->integer('quantity'),
            params:        $request->array('params'),
            paymentMethod: PaymentMethod::from($request->string('payment_method')->value()),
            user:          $user,
            contact:       $request->string('contact')->value() ?: null,
        );

        // 余额支付已在 OrderService 内处理，直接跳转订单详情
        if ($order->status->isTerminal() || $order->status === \App\Enums\OrderStatus::Processing) {
            return redirect()->route('orders.show', $order)
                ->with('success', '下单成功！');
        }

        // 在线支付：跳转支付页面
        return redirect()->route('orders.payment', $order);
    }

    /**
     * 订单详情
     */
    public function show(Request $request, Order $order): Response
    {
        // 验证订单归属（登录用户只能查看自己的订单）
        if ($request->user() && $order->user_id !== $request->user()->id) {
            abort(403);
        }

        $order->load(['product', 'payments', 'cardKeys']);

        return Inertia::render('front/orders/show', [
            'order' => [
                'id'               => $order->id,
                'order_no'         => $order->order_no,
                'status'           => $order->status->value,
                'status_label'     => $order->status->label(),
                'payment_method'   => $order->payment_method?->value,
                'quantity'         => $order->quantity,
                'unit_price'       => $order->unit_price,
                'total_amount'     => $order->total_amount,
                'delivery_content' => $order->delivery_content,
                'fail_reason'      => $order->fail_reason,
                'paid_at'          => $order->paid_at?->toISOString(),
                'completed_at'     => $order->completed_at?->toISOString(),
                'created_at'       => $order->created_at->toISOString(),
                'product'          => [
                    'id'           => $order->product->id,
                    'name'         => $order->product->name,
                    'product_type' => $order->product->product_type->value,
                ],
            ],
        ]);
    }

    /**
     * 支付页面（在线支付跳转）
     */
    public function payment(Order $order): Response
    {
        return Inertia::render('front/orders/payment', [
            'order' => [
                'id'           => $order->id,
                'order_no'     => $order->order_no,
                'total_amount' => $order->total_amount,
                'status'       => $order->status->value,
            ],
        ]);
    }
}
