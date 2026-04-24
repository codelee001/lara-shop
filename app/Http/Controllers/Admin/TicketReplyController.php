<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ticket;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class TicketReplyController extends Controller
{
    public function store(Request $request, Ticket $ticket): RedirectResponse
    {
        if ($ticket->isClosed()) {
            return back()->withErrors(['message' => '工单已关闭']);
        }

        $request->validate(['content' => ['required', 'string', 'max:2000']]);

        $ticket->replies()->create([
            'user_id'    => $request->user()->id,
            'is_admin'   => true,
            'content'    => $request->string('content')->value(),
            'created_at' => now(),
        ]);

        // 管理员回复 → 状态变为 Replied
        $ticket->status = $ticket->status->afterAdminReply();
        $ticket->save();

        return back()->with('success', '回复成功');
    }
}
