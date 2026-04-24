<?php

declare(strict_types=1);

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Station;
use Illuminate\Http\Response;
use Inertia\Inertia;

final class ArticleController extends Controller
{
    public function show(string $slug): Response|\Inertia\Response
    {
        $station = app(Station::class);

        $article = Article::where('station_id', $station->id)
            ->where('slug', $slug)
            ->first();

        if ($article === null) {
            abort(404);
        }

        // 软删除的文章返回 410 Gone
        if ($article->isDeleted()) {
            return response('', 410);
        }

        if (! $article->is_published) {
            abort(404);
        }

        return Inertia::render('front/articles/show', [
            'article' => [
                'id'              => $article->id,
                'title'           => $article->title,
                'content'         => $article->content,
                'seo_keywords'    => $article->seo_keywords,
                'seo_description' => $article->seo_description,
                'published_at'    => $article->published_at?->toISOString(),
            ],
        ]);
    }
}
