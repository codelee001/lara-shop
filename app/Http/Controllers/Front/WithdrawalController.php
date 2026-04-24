<?php

declare(strict_types=1);

namespace App\Http\Controllers\Front;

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
        $user = $request->user();

        $requests = $user->withdrawalRequests()
            ->latest()
            ->paginate(10)
            ->through(fn ($wr) => [
                'id'           => $wr->id,
                'amount'       => $wr->amount,
                'status'       => $wr->status->value,
                'status_label' => $wr->status->label(),
                'account_info' => $wr->account_info,
                'reject_reason'=> $wr->reject_reason,
                'created_at'   => $wr->created_at->toISOString(),
                'reviewed_at'  => $wr->reviewed_at?->toISOString(),
            ]);

        return Inertia::render('front/user/withdraw', [
            'withdrawal_requests' => $requests,
            'balance'             => $user->balance,
            'frozen_balance'      => $user->frozen_balance,
        ]);
    }

    /**
     * 提交提现申请（冻结余额）
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'amount'       => ['required', 'numeric', 'min:0.01'],
            'account_info' => ['required', 'string', 'max:500'],
        ]);

        $user    = $request->user();
        $station = app(Station::class);
        $amount  = number_format((float) $request->input('amount'), 2, '.', '');

        // 冻结余额
        $this->balanceService->freeze($user, $amount);

        WithdrawalRequest::create([
            'user_id'      => $user->id,
            'station_id'   => $station->id,
            'amount'       => $amount,
            'status'       => WithdrawalStatus::Pending,
            'account_info' => $request->input('account_info'),
        ]);

        return back()->with('success', '提现申请已提交，请等待审核');
    }
}
