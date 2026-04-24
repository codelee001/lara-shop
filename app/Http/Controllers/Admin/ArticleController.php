<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Station;
use App\Support\SlugHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class ArticleController extends Controller
{
    public function index(Request $request): Response
    {
        $station  = app(Station::class);
        $articles = Article::where('station_id', $station->id)
            ->where('is_deleted', false)
            ->latest()
            ->paginate(20)
            ->through(fn ($a) => [
                'id'           => $a->id,
                'title'        => $a->title,
                'slug'         => $a->slug,
                'is_published' => $a->is_published,
                'published_at' => $a->published_at?->toISOString(),
                'created_at'   => $a->created_at->toISOString(),
            ]);

        return Inertia::render('admin/articles/index', ['articles' => $articles]);
    }

    public function store(Request $request): RedirectResponse
    {
        $station = app(Station::class);
        $data    = $request->validate([
            'title'           => ['required', 'string', 'max:200'],
            'content'         => ['nullable', 'string'],
            'category'        => ['nullable', 'string', 'max:100'],
            'seo_keywords'    => ['nullable', 'string', 'max:255'],
            'seo_description' => ['nullable', 'string', 'max:500'],
            'is_published'    => ['boolean'],
        ]);

        $slug = SlugHelper::unique(
            SlugHelper::generate($data['title']),
            $station->id
        );

        Article::create($data + [
            'station_id'   => $station->id,
            'slug'         => $slug,
            'published_at' => ($data['is_published'] ?? false) ? now() : null,
        ]);

        return back()->with('success', '文章创建成功');
    }

    public function update(Request $request, Article $article): RedirectResponse
    {
        $data = $request->validate([
            'title'           => ['required', 'string', 'max:200'],
            'content'         => ['nullable', 'string'],
            'seo_keywords'    => ['nullable', 'string', 'max:255'],
            'seo_description' => ['nullable', 'string', 'max:500'],
            'is_published'    => ['boolean'],
        ]);

        if (($data['is_published'] ?? false) && ! $article->is_published) {
            $data['published_at'] = now();
        }

        $article->update($data);

        return back()->with('success', '文章更新成功');
    }

    public function destroy(Article $article): RedirectResponse
    {
        $article->softDelete();

        return back()->with('success', '文章已删除（原 URL 将返回 410）');
    }
}
