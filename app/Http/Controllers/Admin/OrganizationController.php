<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\OrganizationLookupService;
use App\Services\SeoMetaBuilder;
use App\Services\SiteContentService;
use Inertia\Inertia;
use Inertia\Response;

class OrganizationController extends Controller
{
    public function __construct(
        private readonly SiteContentService $siteContent,
        private readonly OrganizationLookupService $lookups,
        private readonly SeoMetaBuilder $seo,
    ) {}

    public function index(): Response
    {
        $seo = $this->seo->forAdmin($this->siteContent->getContent(), 'Divisi & Jabatan');

        return Inertia::render('Admin/Organization', [
            'divisions' => $this->lookups->listDivisions(),
            'ranks' => $this->lookups->listRanks(),
            'seo' => $seo,
        ])->withViewData(['seo' => $seo]);
    }
}
