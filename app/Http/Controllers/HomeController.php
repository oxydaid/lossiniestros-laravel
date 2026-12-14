<?php

namespace App\Http\Controllers;

use App\Services\SeoMetaBuilder;
use App\Services\SiteContentService;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function __construct(
        private readonly SiteContentService $siteContent,
        private readonly SeoMetaBuilder $seo,
    ) {}

    public function index(): Response
    {
        $content = $this->siteContent->getPublicContent();
        $seo = $this->seo->forHome($content);

        return Inertia::render('Home', [
            'content' => $content,
            'highCommand' => Inertia::defer(fn (): array => $this->siteContent->getHighCommand(4)),
            'seo' => $seo,
        ])->withViewData(['seo' => $seo]);
    }
}
