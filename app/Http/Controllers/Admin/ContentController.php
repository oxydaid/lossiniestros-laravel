<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateSiteContentRequest;
use App\Services\SeoMetaBuilder;
use App\Services\SiteContentService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ContentController extends Controller
{
    public function __construct(
        private readonly SiteContentService $siteContent,
        private readonly SeoMetaBuilder $seo,
    ) {}

    public function editContent(): Response
    {
        $content = $this->siteContent->getContent();
        $seo = $this->seo->forAdmin($content, 'Konten & Gambar');

        return Inertia::render('Admin/Content', [
            // Secrets are edited on the integrations page, so this form never sends them back stale.
            'siteContent' => SiteContentService::withoutSecrets($content),
            'defaultContent' => SiteContentService::withoutSecrets(config('faction.default_content')),
            'seo' => $seo,
        ])->withViewData(['seo' => $seo]);
    }

    public function editSeo(): Response
    {
        $content = $this->siteContent->getContent();
        $seo = $this->seo->forAdmin($content, 'SEO & Open Graph');

        return Inertia::render('Admin/Seo', [
            'seoSettings' => $content['seo'],
            'defaultSeo' => config('faction.default_content.seo'),
            'seo' => $seo,
        ])->withViewData(['seo' => $seo]);
    }

    public function update(UpdateSiteContentRequest $request): RedirectResponse
    {
        $payload = $request->normalizedContent();
        $this->siteContent->updateContent($payload);

        $isSeoOnly = array_keys($payload) === ['seo'];

        return back()->with('toast', [
            'type' => 'success',
            'message' => $isSeoOnly
                ? 'Pengaturan SEO & Open Graph berhasil disimpan.'
                : 'Konten utama berhasil disimpan dan langsung live.',
        ]);
    }
}
