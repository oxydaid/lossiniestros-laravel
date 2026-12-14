<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Services\OrganizationLookupService;
use App\Services\SeoMetaBuilder;
use App\Services\SiteContentService;
use Inertia\Inertia;
use Inertia\Response;

class OrganizationPageController extends Controller
{
    public function __construct(
        private readonly SiteContentService $siteContent,
        private readonly OrganizationLookupService $lookups,
        private readonly SeoMetaBuilder $seo,
    ) {}

    public function structure(): Response
    {
        $content = $this->siteContent->getPublicContent();
        $brand = (string) data_get($content, 'brand.name');
        $seo = $this->seo->forPage(
            $content,
            '/structure',
            "Divisi & Jabatan — {$brand}",
            "Struktur komando, pembagian divisi operasional, serta hierarki jabatan resmi {$brand} di Vice Side Roleplay.",
        );

        $activeMembers = Member::query()->where('status', 'Active');

        return Inertia::render('Structure', [
            'divisions' => $this->lookups->listDivisions(),
            'ranks' => $this->lookups->listRanks(),
            'divisionCounts' => (clone $activeMembers)->selectRaw('division, count(*) as total')->groupBy('division')->pluck('total', 'division'),
            'rankCounts' => (clone $activeMembers)->selectRaw('`rank`, count(*) as total')->groupBy('rank')->pluck('total', 'rank'),
            'seo' => $seo,
        ])->withViewData(['seo' => $seo]);
    }

    public function rules(): Response
    {
        $content = $this->siteContent->getPublicContent();
        $brand = (string) data_get($content, 'brand.name');
        $seo = $this->seo->forPage(
            $content,
            '/rules',
            "Rules & Code of Conduct — {$brand}",
            (string) (data_get($content, 'rules.subtitle') ?: "Aturan internal IC & OOC resmi {$brand}."),
        );

        return Inertia::render('Rules', [
            'rules' => $content['rules'],
            'seo' => $seo,
        ])->withViewData(['seo' => $seo]);
    }
}
