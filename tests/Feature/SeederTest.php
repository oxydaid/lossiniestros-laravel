<?php

use App\Models\Division;
use App\Models\Member;
use App\Models\Rank;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Hash;

it('seeds members that only use seeded divisions, ranks and existing pictures', function (): void {
    $this->seed(DatabaseSeeder::class);

    expect([Division::count(), Rank::count(), Member::count()])->toBe([12, 10, 11]);

    foreach (Member::all() as $member) {
        expect(Division::pluck('name'))->toContain($member->division)
            ->and(Rank::pluck('name'))->toContain($member->rank)
            ->and(public_path($member->avatar_url))->toBeFile();
    }
});

it('never seeds the admin with a fixed password', function (): void {
    $this->seed(DatabaseSeeder::class);

    expect(Hash::check('password', User::query()->where('role', 'admin')->value('password')))->toBeFalse();
});
