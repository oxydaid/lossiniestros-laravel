<?php

namespace App\Http\Controllers;

use App\Models\GalleryItem;
use App\Services\SeoMetaBuilder;
use App\Services\SiteContentService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class GalleryController extends Controller
{
    public function __construct(
        private readonly SiteContentService $siteContent,
        private readonly SeoMetaBuilder $seo,
    ) {}

    public function index(Request $request): Response
    {
        $category = $request->string('category')->toString();
        $search = trim($request->string('q')->toString());
        $like = '%'.addcslashes($search, '%_\\').'%';
        $content = $this->siteContent->getContent();
        $brand = (string) data_get($content, 'brand.name');
        $seo = $this->seo->forPage(
            $content,
            '/gallery',
            "Galeri — {$brand}",
            "Foto aktivitas dan momen {$brand} di Vice Side Roleplay.",
        );

        return Inertia::render('Gallery/Index', [
            'items' => GalleryItem::query()
                ->where('is_visible', true)
                ->when($category !== '', fn ($query) => $query->where('category', $category))
                ->when($search !== '', fn ($query) => $query->where(
                    fn ($match) => $match->where('title', 'like', $like)->orWhere('category', 'like', $like),
                ))
                ->latest('id')
                ->paginate(24, ['id', 'title', 'image_url', 'category', 'taken_at'])
                ->withQueryString(),
            'categories' => GalleryItem::query()->where('is_visible', true)->where('category', '!=', '')->distinct()->orderBy('category')->pluck('category'),
            'category' => $category,
            'q' => $search,
            'seo' => $seo,
        ])->withViewData(['seo' => $seo]);
    }
}
