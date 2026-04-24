<?php

declare(strict_types=1);

namespace App\Http\Controllers\Front;

use App\Enums\BalanceLogType;
use App\Http\Controllers\Controller;
use App\Models\Station;
use App\Services\BalanceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class CheckinController extends Controller
{
    public function __construct(
        private readonly BalanceService $balanceService,
    ) {}

    /**
     * 执行签到（每日唯一性检查）
     */
    public function store(Request $request): JsonResponse
    {
        $user    = $request->user();
        $station = app(Station::class);
        $today   = now()->toDateString();

        // 检查今日是否已签到（使用数据库唯一约束防并发）
        $alreadyCheckedIn = DB::table('gm_balance_logs')
            ->where('user_id', $user->id)
            ->where('type', BalanceLogType::Checkin->value)
            ->whereDate('created_at', $today)
            ->exists();

        if ($alreadyCheckedIn) {
            return response()->json([
                'success' => false,
                'message' => '今日已签到，明天再来吧！',
            ], 422);
        }

        $reward = (string) ($station->checkin_reward ?? '0.02');

        $this->balanceService->adjust(
            user:        $user,
            amount:      $reward,
            type:        BalanceLogType::Checkin,
            description: "每日签到奖励（{$today}）",
        );

        return response()->json([
            'success' => true,
            'message' => "签到成功！获得 ¥{$reward} 奖励",
            'reward'  => $reward,
        ]);
    }
}
