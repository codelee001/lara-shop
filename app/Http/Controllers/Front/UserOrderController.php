<?php

declare(strict_types=1);

namespace App\Http\Controllers\Front;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

final class UserOrderController extends Controller
{
    public function index(Request $request): Response
    {
        $request->validate([
            'status' => ['nullable', Rule::enum(OrderStatus::class)],
        ]);

        $user  = $request->user();
        $query = $user->orders()->with('product')->latest();

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        $orders = $query->paginate(15)->through(fn ($order) => [
            'id'           => $order->id,
            'order_no'     => $order->order_no,
            'status'       => $order->status->value,
            'status_label' => $order->status->label(),
            'total_amount' => $order->total_amount,
            'quantity'     => $order->quantity,
            'created_at'   => $order->created_at->toISOString(),
            'product'      => [
                'id'   => $order->product?->id,
                'name' => $order->product?->name ?? '已删除商品',
            ],
        ]);

        return Inertia::render('front/user/orders/index', [
            'orders'        => $orders,
            'current_status'=> $request->query('status'),
            'status_options'=> array_map(
                fn ($case) => ['value' => $case->value, 'label' => $case->label()],
                OrderStatus::cases()
            ),
        ]);
    }
}
