<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\WithdrawalStatus;
use App\Http\Controllers\Controller;
use App\Models\Station;
use App\Models\WithdrawalRequest;
use App\Services\BalanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class WithdrawalController extends Controller
{
    public function __construct(
        private readonly BalanceService $balanceService,
    ) {}

    public function index(Request $request): Response
    {
        $station = app(Station::class);
        $user    = $request->user();

        $query = WithdrawalRequest::with('user:id,name,email')->latest();

        if (! $user->isSuperAdmin()) {
            $query->where('station_id', $station->id);
        }

        $requests = $query->paginate(20)->through(fn ($wr) => [
            'id'           => $wr->id,
            'amount'       => $wr->amount,
            'status'       => $wr->status->value,
            'status_label' => $wr->status->label(),
            'account_info' => $wr->account_info,
            'created_at'   => $wr->created_at->toISOString(),
            'user'         => $wr->user ? ['id' => $wr->user->id, 'name' => $wr->user->name] : null,
        ]);

        return Inertia::render('admin/withdrawals/index', ['requests' => $requests]);
    }

    public function update(Request $request, WithdrawalRequest $withdrawal): RedirectResponse
    {
        $request->validate([
            'action'        => ['required', 'in:approve,reject'],
            'reject_reason' => ['required_if:action,reject', 'nullable', 'string'],
        ]);

        if (! $withdrawal->isPending()) {
            return back()->withErrors(['message' => '该申请已处理']);
        }

        if ($request->input('action') === 'approve') {
            $this->balanceService->deductFrozen($withdrawal->user, (string) $withdrawal->amount);
            $withdrawal->status      = WithdrawalStatus::Approved;
            $withdrawal->reviewed_at = now();
            $withdrawal->save();
            return back()->with('success', '提现申请已通过');
        }

        // 拒绝：解冻余额
        $this->balanceService->unfreeze($withdrawal->user, (string) $withdrawal->amount);
        $withdrawal->status        = WithdrawalStatus::Rejected;
        $withdrawal->reject_reason = $request->string('reject_reason')->value();
        $withdrawal->reviewed_at   = now();
        $withdrawal->save();

        return back()->with('success', '提现申请已拒绝，余额已解冻');
    }
}
