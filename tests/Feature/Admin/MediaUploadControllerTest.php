<?php

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    Storage::fake('public');
});

describe('media upload and deletion', function (): void {
    it('stores uploaded images, replaces previous managed file, and deletes by url', function (): void {
        $admin = User::factory()->create();
        $first = UploadedFile::fake()->image('hero.jpg', 800, 600)->size(100);

        $uploadRes = $this->actingAs($admin)->postJson(route('admin.media.store'), [
            'image' => $first,
            'preset' => 'default',
        ]);

        $uploadRes->assertOk()->assertJsonPath('storage', 'public-storage');
        $firstUrl = (string) $uploadRes->json('url');
        $firstFilename = basename($firstUrl);
        Storage::disk('public')->assertExists("uploads/{$firstFilename}");

        $second = UploadedFile::fake()->image('hero2.jpg', 800, 600)->size(100);
        $replaceRes = $this->actingAs($admin)->postJson(route('admin.media.store'), [
            'image' => $second,
            'preset' => 'default',
            'previous_url' => $firstUrl,
        ]);

        $replaceRes->assertOk();
        $secondUrl = (string) $replaceRes->json('url');
        $secondFilename = basename($secondUrl);
        Storage::disk('public')->assertMissing("uploads/{$firstFilename}");
        Storage::disk('public')->assertExists("uploads/{$secondFilename}");

        $this->actingAs($admin)
            ->deleteJson(route('admin.media.destroy'), ['url' => $secondUrl])
            ->assertOk()
            ->assertJson(['deleted' => true]);

        Storage::disk('public')->assertMissing("uploads/{$secondFilename}");
    });

    it('rejects oversized opengraph images with expected validation message', function (): void {
        $admin = User::factory()->create();
        $tooLargeOg = UploadedFile::fake()->image('og-large.jpg', 1200, 630)->size(250);

        $this->actingAs($admin)
            ->postJson(route('admin.media.store'), [
                'image' => $tooLargeOg,
                'preset' => 'opengraph',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'image' => 'Ukuran gambar Open Graph wajib maksimal 200 KB.',
            ]);
    });

    it('rejects non-image uploads with expected mime validation message', function (): void {
        $admin = User::factory()->create();
        $script = UploadedFile::fake()->create('payload.php', 10, 'application/x-php');

        $this->actingAs($admin)
            ->postJson(route('admin.media.store'), [
                'image' => $script,
                'preset' => 'default',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'image' => 'Format gambar tidak didukung. Gunakan JPG, PNG, WebP, atau AVIF.',
            ]);
    });

    it('ignores path traversal attempts when deleting media', function (): void {
        $admin = User::factory()->create();

        $this->actingAs($admin)
            ->deleteJson(route('admin.media.destroy'), [
                'url' => '/uploads/../../.env',
            ])
            ->assertOk()
            ->assertJson(['deleted' => false]);
    });
});

it('hides the database driver from visitors', function (): void {
    $this->withoutVite();

    $this->get('/')->assertInertia(fn ($page) => $page->where('auth.storageMode', null));
});
