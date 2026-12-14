<?php

use App\Models\Division;
use App\Models\Member;
use Illuminate\Support\Facades\Cache;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    Cache::flush();
});

it('paginates members in deterministic display order', function (): void {
    Member::factory()->count(10)->sequence(
        fn ($seq) => ['display_order' => $seq->index + 1],
    )->create();

    $this->get(route('members.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Members/Index')
            ->has('members.data', 8)
            ->where('members.total', 10)
            ->where('members.data.0.display_order', 1)
        );
});

it('filters members case-insensitively by search, division, and status', function (): void {
    Division::factory()->create(['name' => 'High Command', 'display_order' => 1]);
    Division::factory()->create(['name' => 'Security', 'display_order' => 2]);

    $target = Member::factory()->create([
        'ic_name' => 'Mateo Mendoza',
        'division' => 'High Command',
        'status' => 'Active',
    ]);
    Member::factory()->inactive()->create([
        'ic_name' => 'Mateo Inactive',
        'division' => 'High Command',
    ]);
    Member::factory()->create([
        'ic_name' => 'Carlos Ramirez',
        'division' => 'Security',
        'status' => 'Active',
    ]);

    $this->get(route('members.index', [
        'search' => 'MATEO',
        'division' => 'High Command',
        'status' => 'Active',
    ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Members/Index')
            ->has('members.data', 1)
            ->where('members.data.0.id', $target->id)
            ->where('divisions', ['High Command', 'Security'])
        );
});
