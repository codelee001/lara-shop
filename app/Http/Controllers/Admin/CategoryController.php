<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Station;
use App\Services\CategoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class CategoryController extends Controller
{
    public function __construct(
        private readonly CategoryService $categoryService,
    ) {}

    public function index(): Response
    {
        $station    = app(Station::class);
        $categories = Category::where('station_id', $station->id)
            ->withCount('products')
            ->orderBy('sort_order')
            ->get()
            ->map(fn ($c) => [
                'id'             => $c->id,
                'name'           => $c->name,
                'sort_order'     => $c->sort_order,
                'is_active'      => $c->is_active,
                'products_count' => $c->products_count,
            ]);

        return Inertia::render('admin/categories/index', ['categories' => $categories]);
    }

    public function store(Request $request): RedirectResponse
    {
        $station = app(Station::class);
        $data    = $request->validate([
            'name'       => ['required', 'string', 'max:100'],
            'sort_order' => ['integer', 'min:0'],
            'is_active'  => ['boolean'],
        ]);

        Category::create($data + ['station_id' => $station->id]);
        $this->categoryService->clearCache($station->id);

        return back()->with('success', '分类创建成功');
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $data = $request->validate([
            'name'       => ['required', 'string', 'max:100'],
            'sort_order' => ['integer', 'min:0'],
            'is_active'  => ['boolean'],
        ]);

        $category->update($data);
        $this->categoryService->clearCache($category->station_id);

        return back()->with('success', '分类更新成功');
    }

    public function destroy(Category $category): RedirectResponse
    {
        $category->delete();
        $this->categoryService->clearCache($category->station_id);

        return back()->with('success', '分类已删除');
    }
}
