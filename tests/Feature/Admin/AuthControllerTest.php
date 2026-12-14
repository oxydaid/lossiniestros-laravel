<?php

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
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
            'email' => 'elpatron@lossiniestros.test',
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
            'login' => 'Username/email atau password admin salah.',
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

    it('seeds default admin account that authenticates with username or email', function (): void {
        $this->seed(DatabaseSeeder::class);

        $this->post(route('admin.login.store'), [
            'login' => 'admin@lossiniestros.local',
            'password' => 'password',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticated();
        $this->post(route('admin.logout'))->assertRedirect(route('login'));

        $this->post(route('admin.login.store'), [
            'login' => 'admin',
            'password' => 'password',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticated();
    });
});
