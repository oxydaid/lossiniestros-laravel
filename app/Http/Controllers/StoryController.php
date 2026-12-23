<?php

namespace App\Http\Controllers;

use App\Models\Story;
use App\Services\SeoMetaBuilder;
use App\Services\SiteContentService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class StoryController extends Controller
{
    private const PER_PAGE = 12;

    public function __construct(
        private readonly SiteContentService $siteContent,
        private readonly SeoMetaBuilder $seo,
    ) {}

    public function index(Request $request): Response
    {
        $search = trim($request->string('q')->toString());
        $year = preg_match('/^\d{4}$/', $request->string('year')->toString()) ? $request->string('year')->toString() : '';
        $order = $request->query('order') === 'oldest' ? 'oldest' : 'newest';
        $like = '%'.addcslashes($search, '%_\\').'%';

        $content = $this->siteContent->getContent();
        $brand = (string) data_get($content, 'brand.name');
        $seo = $this->seo->forPage(
            $content,
            '/ssrp',
            "SSRP — {$brand}",
            "Cerita screenshot roleplay {$brand} di Vice Side Roleplay.",
        );

        return Inertia::render('Ssrp/Index', [
            // Reads only the light columns; the chapter number is global, so a search never renumbers.
            'stories' => Story::chaptered()
                ->when($search !== '', fn ($query) => $query->where(
                    fn ($match) => $match->where('title', 'like', $like)->orWhere('participants', 'like', $like),
                ))
                ->when($year !== '', fn ($query) => $query->whereBetween('story_date', ["{$year}-01-01", "{$year}-12-31"]))
                ->orderBy('chapter', $order === 'oldest' ? 'asc' : 'desc')
                ->paginate(self::PER_PAGE, ['id', 'title', 'story_date', 'participants', 'cover_url', 'panel_count', 'chapter'])
                ->withQueryString(),
            'years' => Story::query()->whereNotNull('story_date')->selectRaw('distinct substr(story_date, 1, 4) as year')->orderByDesc('year')->pluck('year'),
            'filters' => ['q' => $search, 'year' => $year, 'order' => $order],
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

        $chapter = (int) Story::chaptered()->whereKey($story->id)->value('chapter');
        $neighbours = Story::chaptered()->whereIn('chapter', [$chapter - 1, $chapter + 1])->get(['id', 'title', 'chapter'])->keyBy('chapter');

        return Inertia::render('Ssrp/Show', [
            'story' => $story->only(['id', 'title', 'participants', 'narrative', 'panels'])
                + ['story_date' => $story->story_date?->format('Y-m-d'), 'chapter' => $chapter],
            'previous' => $neighbours->get($chapter - 1)?->only(['id', 'title']),
            'next' => $neighbours->get($chapter + 1)?->only(['id', 'title']),
            'seo' => $seo,
        ])->withViewData(['seo' => $seo]);
    }

    public function maker(): Response
    {
        $content = $this->siteContent->getPublicContent();
        $brand = (string) data_get($content, 'brand.name');
        $seo = $this->seo->forPage(
            $content,
            '/ssrp-maker',
            "SSRP Maker — {$brand}",
            'Tulis chatlog roleplay langsung di atas screenshot dan unduh sebagai PNG. Semua berjalan di browser.',
        );

        return Inertia::render('Ssrp/Maker', ['seo' => $seo])->withViewData(['seo' => $seo]);
    }
}
