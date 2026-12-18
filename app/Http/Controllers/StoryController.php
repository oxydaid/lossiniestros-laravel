<?php

namespace App\Http\Controllers;

use App\Models\Story;
use App\Services\SeoMetaBuilder;
use App\Services\SiteContentService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class StoryController extends Controller
{
    public function __construct(
        private readonly SiteContentService $siteContent,
        private readonly SeoMetaBuilder $seo,
    ) {}

    public function index(): Response
    {
        $content = $this->siteContent->getContent();
        $brand = (string) data_get($content, 'brand.name');
        $seo = $this->seo->forPage(
            $content,
            '/ssrp',
            "SSRP — {$brand}",
            "Cerita screenshot roleplay {$brand} di Vice Side Roleplay.",
        );

        return Inertia::render('Ssrp/Index', [
            // Summaries read every panel's JSON; keep them cached (Story::flushSummaries on write).
            'stories' => Cache::remember(Story::SUMMARY_CACHE, 3600, fn (): array => Story::query()->newest()->get()->map(fn (Story $story): array => $story->summary())->all()),
            'seo' => $seo,
        ])->withViewData(['seo' => $seo]);
    }

    public function show(Story $story): Response
    {
        $content = $this->siteContent->getContent();
        $brand = (string) data_get($content, 'brand.name');
        $firstText = (string) (collect($story->panels)->firstWhere('text', '!=', '')['text'] ?? '');
        $description = ($story->participants !== '' ? "Bersama {$story->participants}. " : '')
            .Str::limit(Str::before($firstText, "\n"), 160, '');
        $seo = $this->seo->forPage(
            $content,
            "/ssrp/{$story->id}",
            "{$story->title} — {$brand}",
            $description,
            $story->panels[0]['image_url'] ?? '',
        );

        // Ordered newest first, so the next array entry is the previous episode.
        $all = Story::query()->newest()->get(['id', 'title'])->values();
        $index = $all->search(fn (Story $other): bool => $other->id === $story->id);

        return Inertia::render('Ssrp/Show', [
            'story' => $story->only(['id', 'title', 'participants', 'narrative', 'panels'])
                + ['story_date' => $story->story_date?->format('Y-m-d')],
            'previous' => $all->get($index + 1)?->only(['id', 'title']),
            'next' => $index > 0 ? $all->get($index - 1)?->only(['id', 'title']) : null,
            'seo' => $seo,
        ])->withViewData(['seo' => $seo]);
    }
}
