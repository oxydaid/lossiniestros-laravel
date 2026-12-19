<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateProfileRequest;
use App\Models\Member;
use App\Services\MediaStorageService;
use App\Services\SeoMetaBuilder;
use App\Services\SiteContentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    public function __construct(
        private readonly SiteContentService $siteContent,
        private readonly SeoMetaBuilder $seo,
    ) {}

    public function show(Request $request): Response
    {
        $seo = $this->seo->forAdmin($this->siteContent->getContent(), 'Profil Saya');

        return Inertia::render('Profile', [
            'member' => $this->ownMember($request)->only(['id', 'ic_name', 'avatar_url', 'bio', 'rank', 'division']),
            'seo' => $seo,
        ])->withViewData(['seo' => $seo]);
    }

    public function update(UpdateProfileRequest $request, MediaStorageService $media): RedirectResponse
    {
        $member = $this->ownMember($request);
        $attributes = [
            'ic_name' => $request->string('ic_name')->trim()->toString(),
            'bio' => $request->string('bio')->toString(),
        ];

        $avatar = $request->file('avatar');
        if ($avatar !== null) {
            // MemberObserver removes the previous photo once nothing uses it.
            $attributes['avatar_url'] = $media->store($avatar);
        }

        $member->update($attributes);

        return back()->with('toast', ['type' => 'success', 'message' => 'Profil diperbarui.']);
    }

    public function updateBio(Request $request): RedirectResponse
    {
        $bio = $request->validate(['bio' => ['required', 'string', 'max:20000']])['bio'];

        $this->ownMember($request)->update(['bio' => $bio]);

        return redirect()->route('profile.show')->with('toast', ['type' => 'success', 'message' => 'Cerita diterapkan ke profil.']);
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ], [
            'current_password.current_password' => 'Password lama salah.',
            'password.confirmed' => 'Konfirmasi password tidak sama.',
            'password.min' => 'Password baru minimal 8 karakter.',
        ]);

        $user = $request->user();
        abort_if($user === null, 403);
        $user->password = $validated['password'];
        $user->setRememberToken(Str::random(60));
        $user->save();
        $request->session()->regenerate();

        return back()->with('toast', ['type' => 'success', 'message' => 'Password diganti.']);
    }

    private function ownMember(Request $request): Member
    {
        return Member::query()->findOrFail($request->user()?->member_id);
    }
}
