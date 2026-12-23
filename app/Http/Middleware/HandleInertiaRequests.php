<?php

namespace App\Http\Middleware;

use App\Services\SiteContentService;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function __construct(
        private readonly SiteContentService $siteContent,
    ) {}

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'site' => fn (): array => $this->siteContent->getLayoutProps(),
            'auth' => [
                'user' => $user !== null ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'isMember' => $user->member_id !== null,
                    'role' => $user->role,
                ] : null,
                // Only the admin sidebar shows this; visitors have no need to know the database driver.
                'storageMode' => $user?->role !== 'admin' ? null : [
                    'database' => (string) config('database.default'),
                    'media' => 'public-storage',
                ],
            ],
            'flash' => [
                'toast' => fn () => $request->session()->get('toast'),
                'account' => fn () => $request->session()->get('account'),
            ],
        ];
    }
}
