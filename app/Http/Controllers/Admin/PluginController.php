<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Plugin;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class PluginController extends Controller
{
    public function index(): Response
    {
        $plugins = Plugin::all()->map(fn ($p) => [
            'id'         => $p->id,
            'name'       => $p->name,
            'class_name' => $p->class_name,
            'is_active'  => $p->is_active,
            'config'     => $p->config,
        ]);

        return Inertia::render('admin/plugins/index', ['plugins' => $plugins]);
    }

    public function update(Request $request, Plugin $plugin): RedirectResponse
    {
        $request->validate(['is_active' => ['required', 'boolean']]);

        $plugin->is_active = $request->boolean('is_active');
        $plugin->save();

        return back()->with('success', $plugin->is_active ? '插件已启用' : '插件已禁用');
    }
}
