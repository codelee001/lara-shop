<?php

declare(strict_types=1);

namespace App\Http\Controllers\Front;

use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Http\Requests\CreateOrderRequest;
use App\Models\Product;
use App\Models\Station;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;

final class GuestOrderController extends Controller
{
    public function __construct(
        private readonly OrderService $orderService,
    ) {}

    /**
     * 游客下单（无需登录，需填写联系方式）
     */
    public function store(CreateOrderRequest $request, Product $product): RedirectResponse
    {
        $station = app(Station::class);

        // 游客下单必须填写联系方式
        $request->validate([
            'contact' => ['required', 'string', 'max:100'],
        ]);

        // 游客不能使用余额支付
        $paymentMethod = PaymentMethod::from($request->string('payment_method')->value());
        if ($paymentMethod === PaymentMethod::Balance) {
            return back()->withErrors(['payment_method' => '游客无法使用余额支付，请登录后操作']);
        }

        $order = $this->orderService->createOrder(
            station:       $station,
            product:       $product,
            quantity:      $request->integer('quantity'),
            params:        $request->array('params'),
            paymentMethod: $paymentMethod,
            user:          null,
            contact:       $request->string('contact')->value(),
        );

        return redirect()->route('orders.payment', $order);
    }
}
