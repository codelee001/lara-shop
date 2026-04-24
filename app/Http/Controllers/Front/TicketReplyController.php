<?php

declare(strict_types=1);

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\Ticket;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class TicketReplyController extends Controller
{
    public function store(Request $request, Ticket $ticket): RedirectResponse
    {
        $user = $request->user();

        if ($ticket->user_id !== $user->id) {
            abort(403);
        }

        if ($ticket->isClosed()) {
            return back()->withErrors(['message' => '工单已关闭，无法回复']);
        }

        $request->validate(['content' => ['required', 'string', 'max:2000']]);

        $ticket->replies()->create([
            'user_id'    => $user->id,
            'is_admin'   => false,
            'content'    => $request->string('content')->value(),
            'created_at' => now(),
        ]);

        // 用户回复 → 状态变为 Open
        $ticket->status = $ticket->status->afterUserReply();
        $ticket->save();

        return back()->with('success', '回复成功');
    }
}
