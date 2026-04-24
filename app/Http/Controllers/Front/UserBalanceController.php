<?php

declare(strict_types=1);

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class UserBalanceController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        $logs = $user->balanceLogs()
            ->latest('created_at')
            ->paginate(20)
            ->through(fn ($log) => [
                'id'            => $log->id,
                'amount'        => $log->amount,
                'balance_after' => $log->balance_after,
                'type'          => $log->type->value,
                'type_label'    => $log->type->label(),
                'description'   => $log->description,
                'created_at'    => $log->created_at->toISOString(),
            ]);

        return Inertia::render('front/user/balance/index', [
            'logs'    => $logs,
            'balance' => $user->balance,
        ]);
    }
}
