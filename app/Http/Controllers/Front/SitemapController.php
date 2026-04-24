<?php

declare(strict_types=1);

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Station;
use Illuminate\Http\Response;

final class SitemapController extends Controller
{
    public function index(): Response
    {
        $station  = app(Station::class);
        $articles = Article::where('station_id', $station->id)
            ->where('is_published', true)
            ->where('is_deleted', false)
            ->select(['slug', 'updated_at'])
            ->latest('updated_at')
            ->get();

        $baseUrl = request()->getSchemeAndHttpHost();

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

        // 首页
        $xml .= "  <url><loc>{$baseUrl}/</loc><changefreq>daily</changefreq><priority>1.0</priority></url>\n";

        foreach ($articles as $article) {
            $loc     = htmlspecialchars("{$baseUrl}/articles/{$article->slug}");
            $lastmod = $article->updated_at->toAtomString();
            $xml .= "  <url><loc>{$loc}</loc><lastmod>{$lastmod}</lastmod><changefreq>weekly</changefreq><priority>0.7</priority></url>\n";
        }

        $xml .= '</urlset>';

        return response($xml, 200, ['Content-Type' => 'application/xml']);
    }
}
