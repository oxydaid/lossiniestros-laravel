<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpsertGalleryRequest;
use App\Models\GalleryItem;
use App\Services\MediaStorageService;
use App\Services\SeoMetaBuilder;
use App\Services\SiteContentService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class GalleryController extends Controller
{
    public function __construct(
        private readonly SiteContentService $siteContent,
        private readonly SeoMetaBuilder $seo,
        private readonly MediaStorageService $media,
    ) {}

    public function index(): Response
    {
        $seo = $this->seo->forAdmin($this->siteContent->getContent(), 'Galeri Foto');

        return Inertia::render('Admin/Gallery', [
            'items' => GalleryItem::query()->latest('id')->get(['id', 'title', 'image_url', 'category', 'taken_at', 'is_visible']),
            'seo' => $seo,
        ])->withViewData(['seo' => $seo]);
    }

    public function store(UpsertGalleryRequest $request): RedirectResponse
    {
        GalleryItem::query()->create($request->galleryAttributes());

        return back()->with('toast', ['type' => 'success', 'message' => 'Foto tersimpan.']);
    }

    public function update(UpsertGalleryRequest $request, GalleryItem $item): RedirectResponse
    {
        $previousUrl = $item->image_url;
        $item->update($request->galleryAttributes());
        $this->media->deleteUnusedImage($previousUrl);

        return back()->with('toast', ['type' => 'success', 'message' => 'Foto diperbarui.']);
    }

    public function destroy(GalleryItem $item): RedirectResponse
    {
        $item->delete();
        $this->media->deleteUnusedImage($item->image_url);

        return back()->with('toast', ['type' => 'success', 'message' => "\"{$item->title}\" dihapus."]);
    }
}
