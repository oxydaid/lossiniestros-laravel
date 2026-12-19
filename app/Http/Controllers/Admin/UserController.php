<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpsertUserRequest;
use App\Models\User;
use App\Services\SeoMetaBuilder;
use App\Services\SiteContentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Staff accounts (admin/officer) that are not linked to a member. Member logins live in MemberController.
 */
class UserController extends Controller
{
    public function __construct(
        private readonly SiteContentService $siteContent,
        private readonly SeoMetaBuilder $seo,
    ) {}

    public function index(): Response
    {
        $seo = $this->seo->forAdmin($this->siteContent->getContent(), 'Manajemen User');

        return Inertia::render('Admin/Users', [
            'users' => User::query()->whereNull('member_id')->orderBy('name')->get(['id', 'name', 'email', 'role', 'created_at']),
            'seo' => $seo,
        ])->withViewData(['seo' => $seo]);
    }

    public function store(UpsertUserRequest $request): RedirectResponse
    {
        $user = new User($request->validated());
        $user->forceFill(['email_verified_at' => now()])->save();

        return back()->with('toast', ['type' => 'success', 'message' => "User {$user->name} dibuat."]);
    }

    public function update(UpsertUserRequest $request, User $user): RedirectResponse
    {
        abort_if($user->member_id !== null, 404);

        $data = $request->safe()->except('password');
        if ($data['role'] !== 'admin' && $this->isLastAdmin($user)) {
            return back()->with('toast', ['type' => 'error', 'message' => 'Harus ada minimal satu admin.']);
        }
        if ($request->filled('password')) {
            $data['password'] = $request->string('password')->toString();
        }
        $user->update($data);

        return back()->with('toast', ['type' => 'success', 'message' => "User {$user->name} diperbarui."]);
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        abort_if($user->member_id !== null, 404);

        if ($user->is($request->user()) || $this->isLastAdmin($user)) {
            return back()->with('toast', ['type' => 'error', 'message' => 'Akun ini tidak bisa dihapus.']);
        }
        $user->delete();

        return back()->with('toast', ['type' => 'success', 'message' => "User {$user->name} dihapus."]);
    }

    private function isLastAdmin(User $user): bool
    {
        return $user->role === 'admin' && User::query()->where('role', 'admin')->count() <= 1;
    }
}
