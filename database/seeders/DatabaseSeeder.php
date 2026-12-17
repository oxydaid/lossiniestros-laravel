<?php

namespace Database\Seeders;

use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::query()->firstOrCreate(
            ['email' => 'admin@brandalls94.local'],
            [
                'name' => 'admin',
                'role' => 'admin',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ],
        );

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
