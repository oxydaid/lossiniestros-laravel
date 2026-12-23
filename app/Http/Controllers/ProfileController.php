<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateProfileRequest;
use App\Models\Member;
use App\Services\IcStoryGenerator;
use App\Services\MediaStorageService;
use App\Services\SeoMetaBuilder;
use App\Services\SiteContentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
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

    public function show(Request $request, IcStoryGenerator $generator): Response
    {
        $seo = $this->seo->forAdmin($this->siteContent->getContent(), 'Profil Saya');

        return Inertia::render('Profile', [
            'member' => $this->ownMember($request)->only(['id', 'ic_name', 'avatar_url', 'bio', 'rank', 'division']),
            'tidyQuota' => $this->tidyQuota($request),
            'tidyAvailable' => $generator->isConfigured(),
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

    public function tidyBio(Request $request, IcStoryGenerator $generator): JsonResponse
    {
        if (! $generator->isConfigured()) {
            return response()->json(['message' => 'Fitur AI belum diaktifkan oleh admin.'], 503);
        }

        $bio = $request->validate(['bio' => ['required', 'string', 'max:3000']], [
            'bio.required' => 'Tulis bio terlebih dahulu.',
            'bio.max' => 'Maksimal :max karakter untuk dirapikan AI.',
        ])['bio'];

        // Windows counts the wait for the AI against PHP's 30 s limit.
        @set_time_limit(180);

        try {
            return response()->json(['markdown' => $generator->tidy($bio)]);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 502);
        }
    }

    /**
     * @return array{remaining: int, max: int}
     */
    private function tidyQuota(Request $request): array
    {
        $limit = RateLimiter::limiter('bio-tidy')($request)[0];

        return [
            // Same key the throttle:bio-tidy middleware counts under.
            'remaining' => RateLimiter::remaining(md5('bio-tidy'.$limit->key), $limit->maxAttempts),
            'max' => $limit->maxAttempts,
        ];
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            // Strict rules only guard admin accounts; members and officers need 8 characters.
            'password' => ['required', 'confirmed', $request->user()?->role === 'admin' ? Password::defaults() : Password::min(8)],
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
