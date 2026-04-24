<?php

declare(strict_types=1);

namespace App\Http\Controllers\Front;

use App\Events\HomeLoaded;
use App\Http\Controllers\Controller;
use App\Models\Station;
use App\Services\CategoryService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class HomeController extends Controller
{
    public function __construct(
        private readonly CategoryService $categoryService,
    ) {}

    public function index(Request $request): Response
    {
        $station    = app(Station::class);
        $categories = $this->categoryService->getActiveCategories($station);

        // 触发 homeLoaded Hook
        event(new HomeLoaded($station));

        return Inertia::render('front/home', [
            'categories' => $categories->map(fn ($cat) => [
                'id'             => $cat->id,
                'name'           => $cat->name,
                'sort_order'     => $cat->sort_order,
                'active_products_count' => $cat->active_products_count,
            ]),
        ]);
    }
}
