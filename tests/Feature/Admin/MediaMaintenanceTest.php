<?php

use App\Models\GalleryItem;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    Storage::fake('public');
});

it('builds a small webp thumbnail on upload', function (): void {
    $url = (string) $this->actingAs(User::factory()->create())
        ->postJson(route('admin.media.store'), ['image' => UploadedFile::fake()->image('big.png', 1600, 900)])
        ->assertOk()
        ->json('url');

    $thumb = 'uploads/thumbs/'.pathinfo($url, PATHINFO_FILENAME).'.webp';
    Storage::disk('public')->assertExists($thumb);
    expect(getimagesizefromstring(Storage::disk('public')->get($thumb))[0])->toBe(640);
});

it('removes old unused uploads, keeps used ones and rebuilds missing thumbnails', function (): void {
    $disk = Storage::disk('public');
    $png = UploadedFile::fake()->image('a.png', 50, 50)->getContent();
    $disk->put('uploads/used.png', $png);
    $disk->put('uploads/unused.png', $png);
    $disk->put('uploads/thumbs/unused.webp', 'x');
    $disk->put('uploads/fresh.png', $png);
    touch($disk->path('uploads/used.png'), now()->subDays(2)->getTimestamp());
    touch($disk->path('uploads/unused.png'), now()->subDays(2)->getTimestamp());
    GalleryItem::create(['title' => 'Foto', 'image_url' => '/storage/uploads/used.png']);

    $this->artisan('media:maintain --dry-run')->assertSuccessful();
    $disk->assertExists('uploads/unused.png');

    $this->artisan('media:maintain')->assertSuccessful();

    $disk->assertMissing(['uploads/unused.png', 'uploads/thumbs/unused.webp']);
    $disk->assertExists(['uploads/used.png', 'uploads/thumbs/used.webp', 'uploads/fresh.png']);
});
