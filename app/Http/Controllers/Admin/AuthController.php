<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\LoginRequest;
use App\Services\SeoMetaBuilder;
use App\Services\SiteContentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AuthController extends Controller
{
    public function __construct(
        private readonly SiteContentService $siteContent,
        private readonly SeoMetaBuilder $seo,
    ) {}

    public function showLogin(): Response
    {
        $seo = $this->seo->forAdmin($this->siteContent->getContent(), 'Admin Login');

        return Inertia::render('Admin/Login', [
            'seo' => $seo,
        ])->withViewData(['seo' => $seo]);
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $login = trim($request->string('login')->toString());
        $password = $request->string('password')->toString();

        $field = filter_var($login, FILTER_VALIDATE_EMAIL) ? 'email' : 'name';
        $credentials = [
            $field => $login,
            'password' => $password,
        ];

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'login' => 'Username/email atau password salah.',
            ]);
        }

        $request->session()->regenerate();

        if ($request->user()?->role !== 'admin') {
            $request->session()->forget('url.intended');

            return redirect()->route('profile.show')->with('toast', [
                'type' => 'success',
                'message' => 'Berhasil masuk. Silakan atur profil Anda.',
            ]);
        }

        return redirect()->intended(route('admin.dashboard'))->with('toast', [
            'type' => 'success',
            'message' => 'Berhasil masuk ke Admin Dashboard.',
        ]);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('toast', [
            'type' => 'info',
            'message' => 'Anda telah keluar.',
        ]);
    }
}
