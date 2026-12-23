<?php

namespace Database\Seeders;

use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Never a fixed password: set SEED_ADMIN_PASSWORD, or one is generated and shown once.
        $password = (string) config('app.seed_admin_password') ?: Str::password(16, symbols: false);
        $admin = User::query()->firstOrCreate(
            ['email' => 'admin@brandalls94.local'],
            [
                'name' => 'admin',
                'role' => 'admin',
                'password' => Hash::make($password),
                'email_verified_at' => now(),
            ],
        );
        if ($admin->wasRecentlyCreated && ! config('app.seed_admin_password')) {
            $this->command?->warn("Admin dibuat: admin@brandalls94.local / {$password} (simpan sekarang, tidak ditampilkan lagi)");
        }

        /** @var array<string, mixed> $defaultContent */
        $defaultContent = config('faction.default_content');

        SiteSetting::query()->firstOrCreate(
            ['key' => 'main'],
            ['data' => $defaultContent],
        );

        $this->call(OrganizationSeeder::class);

        Artisan::call('members:accounts', [], $this->command?->getOutput());
    }
}
