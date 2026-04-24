<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\CardKeyStatus;
use App\Http\Controllers\Controller;
use App\Models\CardKey;
use App\Models\Product;
use App\Services\CardKeyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class CardKeyController extends Controller
{
    public function __construct(
        private readonly CardKeyService $cardKeyService,
    ) {}

    public function index(Request $request): Response
    {
        $productId = $request->integer('product_id');

        $query = CardKey::with('product:id,name')->latest();

        if ($productId) {
            $query->where('product_id', $productId);
        }

        $keys = $query->paginate(50)->through(fn ($k) => [
            'id'           => $k->id,
            'card_key'     => $k->card_key,
            'status'       => $k->status->value,
            'status_label' => $k->status->label(),
            'product_name' => $k->product?->name ?? '-',
            'used_at'      => $k->used_at?->toISOString(),
        ]);

        // 库存统计
        $stats = $productId ? [
            'unused' => CardKey::where('product_id', $productId)->where('status', CardKeyStatus::Unused)->count(),
            'used'   => CardKey::where('product_id', $productId)->where('status', CardKeyStatus::Used)->count(),
        ] : null;

        return Inertia::render('admin/card-keys/index', [
            'keys'       => $keys,
            'stats'      => $stats,
            'product_id' => $productId,
        ]);
    }

    public function import(Request $request): RedirectResponse
    {
        $request->validate([
            'product_id' => ['required', 'integer', 'exists:gm_products,id'],
            'keys'       => ['required', 'string'],
        ]);

        $keys   = explode("\n", $request->string('keys')->value());
        $result = $this->cardKeyService->batchImport(
            $request->integer('product_id'),
            $keys
        );

        return back()->with('success', "导入成功 {$result['imported']} 条，跳过重复 {$result['duplicates']} 条");
    }

    public function destroy(CardKey $cardKey): RedirectResponse
    {
        if ($cardKey->status === CardKeyStatus::Used) {
            return back()->withErrors(['message' => '已使用的卡密不可删除']);
        }

        $cardKey->delete();

        return back()->with('success', '卡密已删除');
    }
}
