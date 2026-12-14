<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpsertStoryRequest;
use App\Models\Story;
use App\Services\MediaStorageService;
use App\Services\SeoMetaBuilder;
use App\Services\SiteContentService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class StoryController extends Controller
{
    public function __construct(
        private readonly SiteContentService $siteContent,
        private readonly SeoMetaBuilder $seo,
        private readonly MediaStorageService $media,
    ) {}

    public function index(): Response
    {
        $seo = $this->seo->forAdmin($this->siteContent->getContent(), 'Cerita SSRP');

        return Inertia::render('Admin/Stories', [
            // shortcut: sends every panel of every story; load one story on edit once there are hundreds.
            'stories' => Story::query()->newest()->get(['id', 'title', 'story_date', 'participants', 'narrative', 'panels']),
            'seo' => $seo,
        ])->withViewData(['seo' => $seo]);
    }

    public function store(UpsertStoryRequest $request): RedirectResponse
    {
        Story::query()->create($request->storyAttributes());

        return back()->with('toast', ['type' => 'success', 'message' => 'Cerita tersimpan.']);
    }

    public function update(UpsertStoryRequest $request, Story $story): RedirectResponse
    {
        $previous = array_column($story->panels, 'image_url');
        $story->update($request->storyAttributes());
        array_map($this->media->deleteUnusedImage(...), $previous);

        return back()->with('toast', ['type' => 'success', 'message' => 'Cerita diperbarui.']);
    }

    public function destroy(Story $story): RedirectResponse
    {
        $story->delete();
        array_map($this->media->deleteUnusedImage(...), array_column($story->panels, 'image_url'));

        return back()->with('toast', ['type' => 'success', 'message' => "\"{$story->title}\" dihapus."]);
    }
}
