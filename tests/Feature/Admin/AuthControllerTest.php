<?php

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    Cache::flush();
    RateLimiter::clear('admin|127.0.0.1');
});

describe('guest protection', function (): void {
    it('redirects unauthenticated visitors to admin login', function (string $routeName): void {
        $this->get(route($routeName))->assertRedirect(route('login'));
    })->with([
        'dashboard' => 'admin.dashboard',
        'content editor' => 'admin.content',
        'backup' => 'admin.backup.index',
        'members management' => 'admin.members.index',
        'organization lookups' => 'admin.organization',
        'seo settings' => 'admin.seo',
    ]);
});

describe('login and logout', function (): void {
    it('renders the login page for guests', function (): void {
        $this->get(route('login'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Admin/Login'));
    });

    it('authenticates with username or email and logs out cleanly', function (): void {
        $user = User::factory()->create([
            'name' => 'elpatron',
            'email' => 'elpatron@brandalls94.test',
            'password' => Hash::make('secret-pass-123'),
        ]);

        $this->post(route('admin.login.store'), [
            'login' => $user->name,
            'password' => 'secret-pass-123',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($user);

        $this->post(route('admin.logout'))->assertRedirect(route('login'));
        $this->assertGuest();

        $this->post(route('admin.login.store'), [
            'login' => $user->email,
            'password' => 'secret-pass-123',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($user);
    });

    it('rejects invalid credentials with user-visible validation error', function (): void {
        User::factory()->create([
            'name' => 'admin',
            'password' => Hash::make('correct-password'),
        ]);

        $this->post(route('admin.login.store'), [
            'login' => 'admin',
            'password' => 'wrong-password',
        ])->assertSessionHasErrors([
            'login' => 'Username/email atau password salah.',
        ]);

        $this->assertGuest();
    });

    it('rate limits login attempts after five requests per minute', function (): void {
        User::factory()->create([
            'name' => 'admin',
            'password' => Hash::make('correct-password'),
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('admin.login.store'), [
                'login' => 'admin',
                'password' => 'wrong-password',
            ])->assertSessionHasErrors('login');
        }

        $this->post(route('admin.login.store'), [
            'login' => 'admin',
            'password' => 'correct-password',
        ])->assertSessionHasErrors('login');

        $this->assertGuest();
    });

    it('rate limits one IP guessing across many usernames', function (): void {
        for ($i = 0; $i < 20; $i++) {
            $this->post(route('admin.login.store'), ['login' => "user{$i}", 'password' => 'x'])
                ->assertSessionHasErrors('login');
        }

        User::factory()->create(['name' => 'fresh', 'password' => Hash::make('correct-password')]);

        $this->post(route('admin.login.store'), ['login' => 'fresh', 'password' => 'correct-password']);

        $this->assertGuest();
    });

    it('sees the visitor behind a trusted proxy, and ignores the header without one', function (): void {
        Route::get('/_ip', fn (Request $request): string => (string) $request->ip());
        $visit = fn () => $this->get('/_ip', ['X-Forwarded-For' => '203.0.113.9']);

        $visit()->assertContent('127.0.0.1');
        config(['trustedproxy.proxies' => '10.0.0.1, 127.0.0.1']);
        $visit()->assertContent('203.0.113.9');
    });

    it('seeds default admin account that authenticates with username or email', function (): void {
        config(['app.seed_admin_password' => 'seed-pass-1234']);
        $this->seed(DatabaseSeeder::class);

        $this->post(route('admin.login.store'), [
            'login' => 'admin@brandalls94.local',
            'password' => 'seed-pass-1234',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticated();
        $this->post(route('admin.logout'))->assertRedirect(route('login'));

        $this->post(route('admin.login.store'), [
            'login' => 'admin',
            'password' => 'seed-pass-1234',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticated();
    });
});
