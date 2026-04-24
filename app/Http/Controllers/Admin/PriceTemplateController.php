<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\PriceMode;
use App\Http\Controllers\Controller;
use App\Models\PriceTemplate;
use App\Models\PriceTemplateItem;
use App\Models\Station;
use App\Services\PriceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class PriceTemplateController extends Controller
{
    public function __construct(
        private readonly PriceService $priceService,
    ) {}

    public function index(Request $request): Response
    {
        $station   = app(Station::class);
        $templates = PriceTemplate::where('station_id', $station->id)
            ->withCount('items')
            ->get()
            ->map(fn ($t) => [
                'id'          => $t->id,
                'name'        => $t->name,
                'mode'        => $t->mode->value,
                'mode_label'  => $t->mode->label(),
                'multiplier'  => $t->multiplier,
                'is_default'  => $t->is_default,
                'items_count' => $t->items_count,
            ]);

        return Inertia::render('admin/price-templates/index', ['templates' => $templates]);
    }

    public function store(Request $request): RedirectResponse
    {
        $station = app(Station::class);
        $data    = $request->validate([
            'name'       => ['required', 'string', 'max:100'],
            'mode'       => ['required', 'string'],
            'multiplier' => ['required_if:mode,multiplier', 'nullable', 'numeric', 'min:0.01'],
            'is_default' => ['boolean'],
        ]);

        if ($data['is_default'] ?? false) {
            PriceTemplate::where('station_id', $station->id)
                ->where('mode', PriceMode::Multiplier->value)
                ->update(['is_default' => false]);
        }

        PriceTemplate::create($data + ['station_id' => $station->id]);
        $this->priceService->clearStationCache($station->id);

        return back()->with('success', '价格模板创建成功');
    }

    public function update(Request $request, PriceTemplate $priceTemplate): RedirectResponse
    {
        $station = app(Station::class);
        $data    = $request->validate([
            'name'       => ['required', 'string', 'max:100'],
            'multiplier' => ['nullable', 'numeric', 'min:0.01'],
            'is_default' => ['boolean'],
        ]);

        if ($data['is_default'] ?? false) {
            PriceTemplate::where('station_id', $station->id)
                ->where('mode', PriceMode::Multiplier->value)
                ->where('id', '!=', $priceTemplate->id)
                ->update(['is_default' => false]);
        }

        $priceTemplate->update($data);
        $this->priceService->clearStationCache($station->id);

        return back()->with('success', '价格模板更新成功');
    }

    public function destroy(PriceTemplate $priceTemplate): RedirectResponse
    {
        $station = app(Station::class);
        $priceTemplate->delete();
        $this->priceService->clearStationCache($station->id);

        return back()->with('success', '价格模板已删除');
    }
}
