<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\AdminLog;
use App\Models\Order;
use App\Models\Station;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class OrderController extends Controller
{
    public function index(Request $request): Response
    {
        $user    = $request->user();
        $station = app(Station::class);

        $query = Order::with(['product:id,name', 'user:id,name,email'])->latest();

        if (! $user->isSuperAdmin()) {
            $query->where('station_id', $station->id);
        } elseif ($request->filled('station_id')) {
            $query->where('station_id', $request->integer('station_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->value());
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->string('date_from')->value());
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->string('date_to')->value());
        }

        $orders = $query->paginate(20)->through(fn ($o) => [
            'id'           => $o->id,
            'order_no'     => $o->order_no,
            'status'       => $o->status->value,
            'status_label' => $o->status->label(),
            'total_amount' => $o->total_amount,
            'quantity'     => $o->quantity,
            'created_at'   => $o->created_at->toISOString(),
            'product_name' => $o->product?->name ?? '-',
            'user_name'    => $o->user?->name ?? '游客',
        ]);

        return Inertia::render('admin/orders/index', [
            'orders'         => $orders,
            'status_options' => array_map(
                fn ($c) => ['value' => $c->value, 'label' => $c->label()],
                OrderStatus::cases()
            ),
            'filters' => $request->only(['status', 'station_id', 'date_from', 'date_to']),
        ]);
    }

    public function updateStatus(Request $request, Order $order): RedirectResponse
    {
        $request->validate(['status' => ['required', 'string']]);

        $newStatus = OrderStatus::from($request->string('status')->value());
        $oldStatus = $order->status;

        $order->status = $newStatus;
        $order->save();

        // 记录操作日志
        AdminLog::create([
            'user_id'     => $request->user()->id,
            'action'      => 'update_order_status',
            'description' => "订单 {$order->order_no} 状态从 {$oldStatus->label()} 改为 {$newStatus->label()}",
            'ip_address'  => $request->ip(),
            'context'     => ['order_id' => $order->id, 'old' => $oldStatus->value, 'new' => $newStatus->value],
            'created_at'  => now(),
        ]);

        return back()->with('success', '订单状态已更新');
    }
}
