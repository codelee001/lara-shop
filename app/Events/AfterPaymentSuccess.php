<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * 支付成功后触发的 Hook 事件
 */
final class AfterPaymentSuccess
{
    use Dispatchable;

    public function __construct(
        public readonly Order   $order,
        public readonly Payment $payment,
    ) {}
}
