<?php

namespace App\Http\Controllers;

use App\Http\Requests\GenerateStoryRequest;
use App\Services\IcStoryGenerator;
use App\Services\SeoMetaBuilder;
use App\Services\SiteContentService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\RateLimiter;
use Inertia\Inertia;
use Inertia\Response;

class IcStoryController extends Controller
{
    public function __construct(
        private readonly IcStoryGenerator $generator,
        private readonly SiteContentService $siteContent,
        private readonly SeoMetaBuilder $seo,
    ) {}

    public function show(Request $request): Response
    {
        $content = $this->siteContent->getPublicContent();
        $brand = (string) data_get($content, 'brand.name');
        $seo = $this->seo->forPage(
            $content,
            '/story-generator',
            "IC Story Generator — {$brand}",
            "Buat biografi karakter IC bergaya gangster untuk {$brand}.",
        );

        return Inertia::render('IcStory', [
            'available' => $this->generator->isConfigured(),
            'quota' => $this->quota($request),
            'seo' => $seo,
        ])->withViewData(['seo' => $seo]);
    }

    public function generate(GenerateStoryRequest $request): JsonResponse
    {
        if (! $this->generator->isConfigured()) {
            return response()->json(['message' => 'Generator belum diaktifkan oleh admin.'], 503);
        }

        // Windows counts the wait for the AI against PHP's 30 s limit.
        @set_time_limit(180);

        try {
            return response()->json(['markdown' => $this->generator->generate($request->validated())]);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 502);
        }
    }

    /**
     * The tightest of the "ic-story" limits for this visitor.
     *
     * @return array{remaining: int, max: int, resetIn: int}
     */
    private function quota(Request $request): array
    {
        return collect(Arr::wrap(RateLimiter::limiter('ic-story')($request)))
            ->whereInstanceOf(Limit::class)
            ->map(function (Limit $limit): array {
                // Same key the throttle:ic-story middleware counts under.
                $key = md5('ic-story'.$limit->key);

                return [
                    'remaining' => RateLimiter::remaining($key, $limit->maxAttempts),
                    'max' => $limit->maxAttempts,
                    'resetIn' => RateLimiter::availableIn($key),
                ];
            })
            ->sortBy('remaining')
            ->first();
    }
}
