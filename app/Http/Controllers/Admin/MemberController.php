<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpsertMemberRequest;
use App\Models\Member;
use App\Models\User;
use App\Services\MemberAccountService;
use App\Services\OrganizationLookupService;
use App\Services\SeoMetaBuilder;
use App\Services\SiteContentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

class MemberController extends Controller
{
    public function __construct(
        private readonly SiteContentService $siteContent,
        private readonly OrganizationLookupService $lookups,
        private readonly SeoMetaBuilder $seo,
    ) {}

    public function index(Request $request): Response
    {
        $search = trim($request->string('search')->toString());
        $seo = $this->seo->forAdmin($this->siteContent->getContent(), 'Manajemen Anggota');

        $members = Member::query()
            ->filter(['search' => $search])
            ->ordered()
            ->paginate(20, [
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

        return Inertia::render('Admin/Members', [
            'members' => $members,
            'search' => $search,
            'divisions' => $this->lookups->listDivisions(),
            'ranks' => $this->lookups->listRanks(),
            // Only the accounts of the members on this page.
            'accountRoles' => User::query()->whereIn('member_id', $members->pluck('id'))->pluck('role', 'member_id'),
            'seo' => $seo,
        ])->withViewData(['seo' => $seo]);
    }

    public function store(UpsertMemberRequest $request): RedirectResponse
    {
        $member = Member::query()->create($request->memberAttributes());

        return back()->with('toast', [
            'type' => 'success',
            'message' => "{$member->ic_name} berhasil ditambahkan.",
        ]);
    }

    public function update(UpsertMemberRequest $request, Member $member): RedirectResponse
    {
        $member->update($request->memberAttributes($member->avatar_url));

        return back()->with('toast', [
            'type' => 'success',
            'message' => "Data {$member->ic_name} berhasil diperbarui.",
        ]);
    }

    public function account(Request $request, Member $member, MemberAccountService $accounts): RedirectResponse
    {
        $password = $request->validate(
            // Members only need 8 characters; the strict production rules are for admins.
            ['password' => ['required', 'string', Password::min(8), 'max:72']],
            ['password.required' => 'Password wajib diisi.', 'password.min' => 'Password minimal 8 karakter.'],
        )['password'];

        return back()->with('account', ['member' => $member->ic_name, ...$accounts->issue($member, $password)]);
    }

    public function role(Request $request, Member $member): RedirectResponse
    {
        // Full admin is never granted from here.
        $role = $request->validate(['role' => ['required', 'in:member,officer,author']])['role'];
        User::query()->where('member_id', $member->id)->firstOrFail()->update(['role' => $role]);

        return back()->with('toast', ['type' => 'success', 'message' => "Hak akses {$member->ic_name}: {$role}."]);
    }

    public function destroy(Member $member): RedirectResponse
    {
        $name = $member->ic_name;
        $member->delete();

        return back()->with('toast', [
            'type' => 'success',
            'message' => "{$name} dihapus dari daftar.",
        ]);
    }
}
