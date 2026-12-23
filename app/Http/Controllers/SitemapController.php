<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Models\Story;
use App\Services\SeoMetaBuilder;
use App\Services\SiteContentService;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

class SitemapController extends Controller
{
    public function __construct(
        private readonly SiteContentService $siteContent,
        private readonly SeoMetaBuilder $seo,
    ) {}

    public function __invoke(): Response
    {
        // Crawlers hit this often; ten minutes of staleness is fine for a sitemap.
        $xml = Cache::remember('sitemap.xml', 600, fn (): string => $this->build());

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=utf-8',
        ]);
    }

    private function build(): string
    {
        $content = $this->siteContent->getContent();
        /** @var array<string, mixed> $seoConfig */
        $seoConfig = $content['seo'] ?? [];
        $baseUrl = $this->seo->resolveBaseUrl((string) ($seoConfig['canonicalBaseUrl'] ?? ''));

        $stories = Story::query()->newest()->pluck('id')
            ->map(fn (int $id): string => "\n  <url><loc>{$baseUrl}/ssrp/{$id}</loc></url>")
            ->implode('');
        $stories .= Member::query()->where('status', '!=', 'Retired')->ordered()->pluck('id')
            ->map(fn (int $id): string => "\n  <url><loc>{$baseUrl}/members/{$id}</loc></url>")
            ->implode('');

        return <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
  <url>
    <loc>{$baseUrl}/</loc>
    <changefreq>weekly</changefreq>
    <priority>1.0</priority>
  </url>
  <url>
    <loc>{$baseUrl}/members</loc>
    <changefreq>daily</changefreq>
    <priority>0.8</priority>
  </url>
  <url>
    <loc>{$baseUrl}/structure</loc>
    <changefreq>weekly</changefreq>
    <priority>0.7</priority>
  </url>
  <url>
    <loc>{$baseUrl}/rules</loc>
    <changefreq>monthly</changefreq>
    <priority>0.5</priority>
  </url>
  <url>
    <loc>{$baseUrl}/gallery</loc>
    <changefreq>weekly</changefreq>
    <priority>0.6</priority>
  </url>
  <url>
    <loc>{$baseUrl}/ssrp</loc>
    <changefreq>weekly</changefreq>
    <priority>0.6</priority>
  </url>
  <url>
    <loc>{$baseUrl}/ssrp-maker</loc>
    <changefreq>monthly</changefreq>
    <priority>0.5</priority>
  </url>
  <url>
    <loc>{$baseUrl}/treasury</loc>
    <changefreq>weekly</changefreq>
    <priority>0.5</priority>
  </url>{$stories}
</urlset>
XML;
    }
}
