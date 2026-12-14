<?php

use App\Models\Division;
use App\Models\Member;
use App\Models\Rank;
use Database\Seeders\DatabaseSeeder;

it('seeds members that only use seeded divisions, ranks and existing pictures', function (): void {
    $this->seed(DatabaseSeeder::class);

    expect([Division::count(), Rank::count(), Member::count()])->toBe([12, 10, 11]);

    foreach (Member::all() as $member) {
        expect(Division::pluck('name'))->toContain($member->division)
            ->and(Rank::pluck('name'))->toContain($member->rank)
            ->and(public_path($member->avatar_url))->toBeFile();
    }
});
