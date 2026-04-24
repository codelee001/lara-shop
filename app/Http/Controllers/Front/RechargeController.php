<?php

declare(strict_types=1);

namespace App\Http\Controllers\Front;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\ProductType;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Station;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class RechargeController extends Controller
{
    public function __construct(
        private readonly PaymentService $paymentService,
    ) {}

    /**
     * 发起余额充值
     * 创建一个特殊的充值订单（product_id=0，product_type=self_operated）
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'amount'         => ['required', 'numeric', 'min:0.01', 'max:9999.99'],
            'payment_method' => ['required', 'in:alipay,wechat,qq,third_party'],
        ]);

        $station = app(Station::class);
        $user    = $request->user();
        $amount  = number_format((float) $request->input('amount'), 2, '.', '');

        // 创建充值订单（特殊订单，product_id 为 null）
        $order = Order::create([
            'order_no'       => Order::generateOrderNo(),
            'station_id'     => $station->id,
            'user_id'        => $user->id,
            'product_id'     => null,
            'quantity'       => 1,
            'unit_price'     => $amount,
            'total_amount'   => $amount,
            'status'         => OrderStatus::Pending,
            'payment_method' => PaymentMethod::from($request->input('payment_method')),
            'params'         => ['type' => 'recharge'],
        ]);

        // 生成支付链接
        $payType = match($request->input('payment_method')) {
            'wechat' => 'wxpay',
            'qq'     => 'qqpay',
            default  => 'alipay',
        };

        $payUrl = $this->paymentService->buildPaymentUrl($order, $station, $payType);

        return redirect($payUrl);
    }
}
