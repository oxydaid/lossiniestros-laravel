<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Services\OrganizationLookupService;
use App\Services\SeoMetaBuilder;
use App\Services\SiteContentService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class MemberDirectoryController extends Controller
{
    public function __construct(
        private readonly SiteContentService $siteContent,
        private readonly OrganizationLookupService $lookups,
        private readonly SeoMetaBuilder $seo,
    ) {}

    public function index(Request $request): Response
    {
        $filters = [
            'search' => trim($request->string('search')->toString()),
            'division' => trim($request->string('division')->toString()) ?: 'ALL',
            'status' => trim($request->string('status')->toString()) ?: 'ALL',
        ];

        $members = Member::query()
            ->filter($filters)
            ->ordered()
            ->paginate(8, [
                'id',
                'ic_name',
                'avatar_url',
                'division',
                'rank',
                'bio',
                'is_high_command',
                'display_order',
                'status',
            ])
            ->withQueryString();

        $seo = $this->seo->forMembers($this->siteContent->getContent());

        return Inertia::render('Members/Index', [
            'members' => $members,
            'divisions' => $this->lookups->listMemberFilterDivisions(),
            'filters' => $filters,
            'seo' => $seo,
        ])->withViewData(['seo' => $seo]);
    }

    public function show(Member $member): Response
    {
        $content = $this->siteContent->getContent();
        $brand = (string) data_get($content, 'brand.name', '');
        $bioText = Str::of($member->bio ?? '')->markdown(['html_input' => 'strip'])->stripTags()->squish();
        $description = $bioText->isNotEmpty()
            ? $bioText->limit(155)->toString()
            : "{$member->rank} - {$member->division} {$brand}.";
        $seo = $this->seo->forPage($content, "/members/{$member->id}", "{$member->ic_name} - {$brand}", $description, $member->avatar_url);

        return Inertia::render('Members/Show', [
            'member' => $member,
            'colleagues' => Member::query()
                ->where('division', $member->division)
                ->whereKeyNot($member->id)
                ->where('status', 'Active')
                ->ordered()
                ->limit(4)
                ->get(['id', 'ic_name', 'avatar_url', 'rank']),
            'seo' => $seo,
        ])->withViewData(['seo' => $seo]);
    }
}
