<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\TicketStatus;
use App\Http\Controllers\Controller;
use App\Models\Station;
use App\Models\Ticket;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class TicketController extends Controller
{
    public function index(Request $request): Response
    {
        $station = app(Station::class);
        $user    = $request->user();

        $query = Ticket::with(['user:id,name', 'order:id,order_no'])->latest();

        if (! $user->isSuperAdmin()) {
            $query->where('station_id', $station->id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->value());
        } else {
            $query->where('status', TicketStatus::Open->value);
        }

        $tickets = $query->paginate(20)->through(fn ($t) => [
            'id'           => $t->id,
            'subject'      => $t->subject,
            'status'       => $t->status->value,
            'status_label' => $t->status->label(),
            'created_at'   => $t->created_at->toISOString(),
            'user'         => $t->user ? ['id' => $t->user->id, 'name' => $t->user->name] : null,
            'order'        => $t->order ? ['id' => $t->order->id, 'order_no' => $t->order->order_no] : null,
        ]);

        return Inertia::render('admin/tickets/index', ['tickets' => $tickets]);
    }

    public function show(Ticket $ticket): Response
    {
        $ticket->load(['replies.user:id,name', 'user:id,name', 'order:id,order_no']);

        return Inertia::render('admin/tickets/show', [
            'ticket' => [
                'id'      => $ticket->id,
                'subject' => $ticket->subject,
                'status'  => $ticket->status->value,
                'status_label' => $ticket->status->label(),
                'is_closed'    => $ticket->isClosed(),
                'user'    => $ticket->user ? ['id' => $ticket->user->id, 'name' => $ticket->user->name] : null,
                'order'   => $ticket->order ? ['id' => $ticket->order->id, 'order_no' => $ticket->order->order_no] : null,
                'replies' => $ticket->replies->map(fn ($r) => [
                    'id'         => $r->id,
                    'content'    => $r->content,
                    'is_admin'   => $r->is_admin,
                    'created_at' => $r->created_at->toISOString(),
                    'user'       => $r->user ? ['id' => $r->user->id, 'name' => $r->user->name] : null,
                ]),
            ],
        ]);
    }

    public function close(Ticket $ticket): RedirectResponse
    {
        $ticket->status = TicketStatus::Closed;
        $ticket->save();

        return back()->with('success', '工单已关闭');
    }
}
