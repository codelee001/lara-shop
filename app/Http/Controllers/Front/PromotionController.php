<?php

declare(strict_types=1);

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Support\PromotionHelper;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class PromotionController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        $promotions = $user->promotionsAsReferrer()
            ->with(['referee:id,name', 'order:id,order_no,total_amount'])
            ->latest('created_at')
            ->paginate(15)
            ->through(fn ($p) => [
                'id'            => $p->id,
                'reward_amount' => $p->reward_amount,
                'created_at'    => $p->created_at->toISOString(),
                'referee'       => $p->referee ? ['id' => $p->referee->id, 'name' => $p->referee->name] : null,
                'order'         => $p->order ? [
                    'id'           => $p->order->id,
                    'order_no'     => $p->order->order_no,
                    'total_amount' => $p->order->total_amount,
                ] : null,
            ]);

        $totalReward = $user->promotionsAsReferrer()->sum('reward_amount');

        return Inertia::render('front/user/promotions/index', [
            'promotions'    => $promotions,
            'total_reward'  => number_format((float) $totalReward, 2),
            'referral_link' => PromotionHelper::generateLink($user),
            'referral_count'=> $user->referrals()->count(),
        ]);
    }
}
