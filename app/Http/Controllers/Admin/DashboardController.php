<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GalleryItem;
use App\Models\Member;
use App\Models\RecruitmentApplication;
use App\Models\Story;
use App\Services\SeoMetaBuilder;
use App\Services\SiteContentService;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __construct(
        private readonly SiteContentService $siteContent,
        private readonly SeoMetaBuilder $seo,
    ) {}

    public function __invoke(): Response
    {
        $seo = $this->seo->forAdmin($this->siteContent->getContent(), 'Dashboard');

        return Inertia::render('Admin/Dashboard', [
            'stats' => [
                'members' => Member::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
                'applications' => RecruitmentApplication::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
                'gallery' => GalleryItem::query()->count(),
                'stories' => Story::query()->count(),
            ],
            'divisions' => Member::query()
                ->where('status', 'Active')
                ->selectRaw('division, count(*) as total')
                ->groupBy('division')
                ->orderByDesc('total')
                ->limit(8)
                ->get(),
            'latestApplications' => RecruitmentApplication::query()
                ->latest('id')
                ->limit(5)
                ->get(['id', 'ic_name', 'discord_tag', 'status', 'created_at']),
            'latestMembers' => Member::query()
                ->latest('updated_at')
                ->limit(5)
                ->get(['id', 'ic_name', 'avatar_url', 'rank', 'division', 'updated_at']),
            'seo' => $seo,
        ])->withViewData(['seo' => $seo]);
    }
}
