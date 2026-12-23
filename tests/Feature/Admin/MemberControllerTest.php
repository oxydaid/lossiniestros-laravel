<?php

use App\Models\Member;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    Cache::flush();
    Storage::fake('public');
});

describe('member CRUD', function (): void {
    it('validates required fields and returns expected Indonesian error messages', function (): void {
        $admin = User::factory()->create();

        $this->actingAs($admin)
            ->post(route('admin.members.store'), [])
            ->assertSessionHasErrors([
                'ic_name' => 'Nama IC wajib diisi.',
                'division' => 'Divisi wajib diisi.',
                'rank' => 'Jabatan wajib diisi.',
            ]);
    });

    it('creates, updates, and deletes a member while cleaning up managed avatar files', function (): void {
        $admin = User::factory()->create();
        $avatar = UploadedFile::fake()->image('avatar.jpg', 400, 500)->size(80);
        $upload = $this->actingAs($admin)->postJson(route('admin.media.store'), ['image' => $avatar]);
        $avatarUrl = (string) $upload->json('url');
        $avatarFilename = basename($avatarUrl);

        $this->actingAs($admin)
            ->post(route('admin.members.store'), [
                'ic_name' => 'Salvador Cortez',
                'avatar_url' => $avatarUrl,
                'division' => 'Security',
                'rank' => 'Soldado',
                'bio' => 'Penjaga mansion.',
                'is_high_command' => false,
                'display_order' => 50,
                'status' => 'Active',
            ])
            ->assertRedirect();

        $member = Member::query()->where('ic_name', 'Salvador Cortez')->firstOrFail();
        $this->assertModelExists($member);

        $this->actingAs($admin)
            ->put(route('admin.members.update', $member), [
                'ic_name' => 'Salvador Cortez Jr',
                'avatar_url' => $avatarUrl,
                'division' => 'Security',
                'rank' => 'Sicario',
                'bio' => 'Updated bio.',
                'is_high_command' => true,
                'display_order' => 1,
                'status' => 'Active',
            ])
            ->assertRedirect();

        expect($member->fresh()?->rank)->toBe('Sicario');

        $this->actingAs($admin)
            ->delete(route('admin.members.destroy', $member))
            ->assertRedirect();

        $this->assertModelMissing($member);
        Storage::disk('public')->assertMissing("uploads/{$avatarFilename}");
    });
});

it('pages and searches members on the server', function (): void {
    Member::factory()->count(25)->create();
    Member::factory()->create(['ic_name' => 'Zed Unik']);

    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)->get(route('admin.members.index'))
        ->assertInertia(fn ($page) => $page->has('members.data', 20)->where('members.total', 26));
    $this->get(route('admin.members.index', ['search' => 'zed unik']))
        ->assertInertia(fn ($page) => $page->has('members.data', 1)->where('members.data.0.ic_name', 'Zed Unik'));
});
