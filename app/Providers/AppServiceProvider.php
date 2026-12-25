<?php

namespace App\Providers;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureModels();
        $this->configureRateLimiting();
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }

    protected function configureModels(): void
    {
        Model::preventLazyLoading(! app()->isProduction());
        Model::preventSilentlyDiscardingAttributes(! app()->isProduction());
    }

    protected function configureRateLimiting(): void
    {
        // Kept in the cache store, so the limit survives restarts and holds across workers.
        RateLimiter::for('recruitment', fn (Request $request): Limit => Limit::perHour(3)
            ->by('recruitment|'.$request->ip())
            ->response(fn (Request $req, array $headers) => back()->withErrors([
                'ic_name' => 'Terlalu banyak lamaran dari jaringan ini. Coba lagi dalam 1 jam.',
            ])));

        RateLimiter::for('leave', fn (Request $request): Limit => Limit::perHour(5)
            ->by('leave|'.$request->user()->id)
            ->response(fn (Request $req, array $headers) => back()->withErrors([
                'reason' => 'Terlalu banyak pengajuan izin. Coba lagi dalam 1 jam.',
            ])));

        // Every request spends AI quota: cap each visitor, and the whole site per day.
        RateLimiter::for('ic-story', fn (Request $request): array => [
            // 5 stories per account (the route requires login), quota resets 5 days after the first one.
            Limit::perMinutes(5 * 24 * 60, 5)->by('ic-story|'.$request->user()->id),
            Limit::perDay(100)->by('ic-story|all'),
        ]);

        // Tidying a bio also spends AI quota: 5 per account a day, 100 for the whole site.
        RateLimiter::for('bio-tidy', fn (Request $request): array => [
            Limit::perDay(5)->by('bio-tidy|'.$request->user()?->id),
            Limit::perDay(100)->by('bio-tidy|all'),
        ]);

        Gate::define('admin', fn (User $user): bool => $user->role === 'admin');
        Gate::define('panel', fn (User $user): bool => in_array($user->role, ['admin', 'officer'], true));
        // Authors only write SSRP stories and upload gallery photos.
        Gate::define('author', fn (User $user): bool => in_array($user->role, ['admin', 'officer', 'author'], true));

        RateLimiter::for('login', function (Request $request): array {
            $key = Str::transliterate(Str::lower($request->string('login')->toString()).'|'.$request->ip());
            $tooMany = function (Request $req, array $headers) {
                $seconds = (int) ($headers['Retry-After'] ?? 60);

                return back()->withErrors([
                    'login' => "Terlalu banyak percobaan login. Coba lagi dalam {$seconds} detik.",
                ]);
            };

            return [
                Limit::perMinute(5)->by($key)->response($tooMany),
                // One IP guessing a password across many usernames never trips the per-username limit.
                Limit::perMinute(20)->by('login-ip|'.$request->ip())->response($tooMany),
            ];
        });
    }
}
