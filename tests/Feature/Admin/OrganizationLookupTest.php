<?php

use App\Models\Division;
use App\Models\Member;
use App\Models\Rank;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

beforeEach(function (): void {
    Cache::flush();
});

describe('divisions', function (): void {
    it('cascades division rename to members and rejects case-insensitive duplicates', function (): void {
        $admin = User::factory()->create();
        $division = Division::factory()->create(['name' => 'Tactical Operations', 'display_order' => 1]);
        $member = Member::factory()->create(['division' => 'Tactical Operations']);

        $this->actingAs($admin)
            ->put(route('admin.divisions.update', $division), [
                'name' => 'Special Tactics',
                'description' => 'Updated description',
                'display_order' => 3,
            ])
            ->assertRedirect();

        expect($member->fresh()?->division)->toBe('Special Tactics');

        $this->actingAs($admin)
            ->post(route('admin.divisions.store'), [
                'name' => 'special tactics',
                'description' => 'Duplicate',
                'display_order' => 9,
            ])
            ->assertSessionHasErrors([
                'name' => 'Nama divisi sudah ada.',
            ]);
    });
});

describe('ranks', function (): void {
    it('cascades rank rename to members and rejects case-insensitive duplicates', function (): void {
        $admin = User::factory()->create();
        $rank = Rank::factory()->create(['name' => 'Soldado', 'hierarchy_level' => 7]);
        $member = Member::factory()->create(['rank' => 'Soldado']);

        $this->actingAs($admin)
            ->put(route('admin.ranks.update', $rank), [
                'name' => 'Operador',
                'hierarchy_level' => 7,
                'description' => 'Renamed rank',
            ])
            ->assertRedirect();

        expect($member->fresh()?->rank)->toBe('Operador');

        $this->actingAs($admin)
            ->post(route('admin.ranks.store'), [
                'name' => 'OPERADOR',
                'hierarchy_level' => 8,
                'description' => 'Duplicate',
            ])
            ->assertSessionHasErrors([
                'name' => 'Nama jabatan sudah ada.',
            ]);
    });
});
