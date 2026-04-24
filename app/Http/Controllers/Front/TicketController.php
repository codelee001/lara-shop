<?php

declare(strict_types=1);

namespace App\Http\Controllers\Front;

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
        $user    = $request->user();
        $station = app(Station::class);

        $tickets = Ticket::where('user_id', $user->id)
            ->where('station_id', $station->id)
            ->with('order:id,order_no')
            ->latest()
            ->paginate(10)
            ->through(fn ($t) => [
                'id'         => $t->id,
                'subject'    => $t->subject,
                'status'     => $t->status->value,
                'status_label' => $t->status->label(),
                'created_at' => $t->created_at->toISOString(),
                'order'      => $t->order ? ['id' => $t->order->id, 'order_no' => $t->order->order_no] : null,
            ]);

        return Inertia::render('front/tickets/index', ['tickets' => $tickets]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'order_id' => ['required', 'integer'],
            'subject'  => ['required', 'string', 'max:200'],
            'content'  => ['required', 'string', 'max:2000'],
        ]);

        $user    = $request->user();
        $station = app(Station::class);

        $ticket = Ticket::create([
            'station_id' => $station->id,
            'user_id'    => $user->id,
            'order_id'   => $request->integer('order_id'),
            'subject'    => $request->string('subject')->value(),
            'status'     => TicketStatus::Open,
        ]);

        $ticket->replies()->create([
            'user_id'    => $user->id,
            'is_admin'   => false,
            'content'    => $request->string('content')->value(),
            'created_at' => now(),
        ]);

        return redirect()->route('tickets.show', $ticket)->with('success', '工单已提交');
    }

    public function show(Request $request, Ticket $ticket): Response
    {
        if ($ticket->user_id !== $request->user()->id) {
            abort(403);
        }

        $ticket->load(['replies.user:id,name', 'order:id,order_no']);

        return Inertia::render('front/tickets/show', [
            'ticket' => [
                'id'      => $ticket->id,
                'subject' => $ticket->subject,
                'status'  => $ticket->status->value,
                'status_label' => $ticket->status->label(),
                'is_closed'    => $ticket->isClosed(),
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
}
