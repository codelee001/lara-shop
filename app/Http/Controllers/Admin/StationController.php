<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Station;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class StationController extends Controller
{
    public function index(): Response
    {
        $stations = Station::latest()->paginate(20)->through(fn ($s) => [
            'id'        => $s->id,
            'name'      => $s->name,
            'domain'    => $s->domain,
            'theme'     => $s->theme,
            'is_active' => $s->is_active,
            'created_at'=> $s->created_at->toISOString(),
        ]);

        return Inertia::render('admin/stations/index', ['stations' => $stations]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name'              => ['required', 'string', 'max:100'],
            'domain'            => ['required', 'string', 'max:100', 'unique:gm_stations,domain'],
            'theme'             => ['nullable', 'string', 'max:64'],
            'checkin_reward'    => ['nullable', 'numeric', 'min:0'],
            'promotion_rate'    => ['nullable', 'numeric', 'min:0', 'max:1'],
            'enforce_min_price' => ['boolean'],
        ]);

        Station::create($data + ['is_active' => true]);

        return back()->with('success', '分站创建成功');
    }

    public function update(Request $request, Station $station): RedirectResponse
    {
        $data = $request->validate([
            'name'              => ['required', 'string', 'max:100'],
            'domain'            => ['required', 'string', 'max:100', "unique:gm_stations,domain,{$station->id}"],
            'theme'             => ['nullable', 'string', 'max:64'],
            'is_active'         => ['boolean'],
            'checkin_reward'    => ['nullable', 'numeric', 'min:0'],
            'promotion_rate'    => ['nullable', 'numeric', 'min:0', 'max:1'],
            'enforce_min_price' => ['boolean'],
            'seo_config'        => ['nullable', 'array'],
        ]);

        $station->update($data);

        return back()->with('success', '分站更新成功');
    }

    public function destroy(Station $station): RedirectResponse
    {
        if ($station->id === 1) {
            return back()->withErrors(['message' => '主站不可删除']);
        }

        $station->delete();

        return back()->with('success', '分站已删除');
    }
}
