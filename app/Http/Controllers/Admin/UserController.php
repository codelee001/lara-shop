<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\BalanceLogType;
use App\Http\Controllers\Controller;
use App\Models\AdminLog;
use App\Models\Station;
use App\Models\User;
use App\Services\BalanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class UserController extends Controller
{
    public function __construct(
        private readonly BalanceService $balanceService,
    ) {}

    public function index(Request $request): Response
    {
        $station = app(Station::class);
        $user    = $request->user();

        $query = User::where('is_super_admin', false)->latest();

        if (! $user->isSuperAdmin()) {
            $query->where('station_id', $station->id);
        }

        $users = $query->paginate(20)->through(fn ($u) => [
            'id'             => $u->id,
            'name'           => $u->name,
            'email'          => $u->email,
            'balance'        => $u->balance,
            'frozen_balance' => $u->frozen_balance,
            'is_banned'      => $u->is_banned,
            'created_at'     => $u->created_at->toISOString(),
        ]);

        return Inertia::render('admin/users/index', ['users' => $users]);
    }

    public function adjustBalance(Request $request, User $user): RedirectResponse
    {
        $request->validate([
            'amount'      => ['required', 'numeric'],
            'description' => ['required', 'string', 'max:255'],
        ]);

        $amount = number_format((float) $request->input('amount'), 2, '.', '');

        $this->balanceService->adjust(
            user:        $user,
            amount:      $amount,
            type:        BalanceLogType::ManualAdjust,
            description: $request->string('description')->value(),
        );

        AdminLog::create([
            'user_id'     => $request->user()->id,
            'action'      => 'adjust_balance',
            'description' => "调整用户 {$user->name} 余额 {$amount}",
            'ip_address'  => $request->ip(),
            'context'     => ['target_user_id' => $user->id, 'amount' => $amount],
            'created_at'  => now(),
        ]);

        return back()->with('success', '余额调整成功');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $request->validate(['is_banned' => ['required', 'boolean']]);

        $user->is_banned = $request->boolean('is_banned');
        $user->save();

        return back()->with('success', $user->is_banned ? '用户已封禁' : '用户已解封');
    }
}
