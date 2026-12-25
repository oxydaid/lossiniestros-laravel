<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Services\SeoMetaBuilder;
use App\Services\SiteContentService;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Public on purpose: other factions should see the gang is active.
 */
class AnnouncementController extends Controller
{
    public function index(SiteContentService $siteContent, SeoMetaBuilder $seoBuilder): Response
    {
        $content = $siteContent->getContent();
        $brand = (string) data_get($content, 'brand.name');
        $seo = $seoBuilder->forPage($content, '/announcements', "Pengumuman — {$brand}", "Pengumuman terbaru dari {$brand}.");

        return Inertia::render('Announcements/Index', [
            'announcements' => Announcement::query()->latest('id')->paginate(10, ['id', 'title', 'body', 'author_name', 'created_at']),
            'seo' => $seo,
        ])->withViewData(['seo' => $seo]);
    }
}
