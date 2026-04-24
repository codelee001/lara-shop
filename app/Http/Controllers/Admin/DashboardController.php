<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Enums\TicketStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Station;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class DashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $user    = $request->user();
        $station = app(Station::class);
        $today   = now()->toDateString();

        // 超级管理员看全平台数据，分站管理员看本站数据
        $orderQuery  = Order::query();
        $userQuery   = User::query();
        $ticketQuery = Ticket::query();

        if (! $user->isSuperAdmin()) {
            $orderQuery->where('station_id', $station->id);
            $userQuery->where('station_id', $station->id);
            $ticketQuery->where('station_id', $station->id);
        }

        $todayOrders  = (clone $orderQuery)->whereDate('created_at', $today)->count();
        $todayRevenue = (clone $orderQuery)
            ->whereDate('paid_at', $today)
            ->where('status', '!=', OrderStatus::Pending->value)
            ->sum('total_amount');
        $totalUsers   = $userQuery->count();
        $openTickets  = $ticketQuery->where('status', TicketStatus::Open->value)->count();

        return Inertia::render('admin/dashboard', [
            'stats' => [
                'today_orders'  => $todayOrders,
                'today_revenue' => number_format((float) $todayRevenue, 2),
                'total_users'   => $totalUsers,
                'open_tickets'  => $openTickets,
            ],
            'is_super_admin' => $user->isSuperAdmin(),
        ]);
    }
}
