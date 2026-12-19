<?php

use App\Models\User;
use App\Services\MediaStorageService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    Storage::fake('public');
});

function storedSize(string $url): array
{
    return getimagesizefromstring(Storage::disk('public')->get('uploads/'.basename($url)));
}

it('scales wide uploads down to the width limit and keeps their format', function (string $name, int $type): void {
    $url = app(MediaStorageService::class)->store(UploadedFile::fake()->image($name, 3000, 1500));

    [$width, $height, $storedType] = storedSize($url);
    expect($width)->toBe(MediaStorageService::MAX_WIDTH)
        ->and($height)->toBe(960)
        ->and($storedType)->toBe($type);
    Storage::disk('public')->assertExists('uploads/thumbs/'.pathinfo($url, PATHINFO_FILENAME).'.webp');
})->with([
    'jpeg' => ['a.jpg', IMAGETYPE_JPEG],
    'png' => ['a.png', IMAGETYPE_PNG],
]);

it('leaves pictures that already fit untouched', function (): void {
    $file = UploadedFile::fake()->image('small.jpg', 800, 600);
    $bytes = $file->get();

    $url = app(MediaStorageService::class)->store($file);

    expect(Storage::disk('public')->get('uploads/'.basename($url)))->toBe($bytes);
});

it('refuses pictures with too many pixels before decoding them', function (): void {
    // 4100 x 4100 is 16.8 million pixels but compresses to a few KB.
    $huge = UploadedFile::fake()->image('huge.png', 4100, 4100);

    $this->actingAs(User::factory()->create(['role' => 'admin']))
        ->postJson(route('admin.media.store'), ['image' => $huge])
        ->assertUnprocessable()->assertJsonValidationErrors('image');

    expect(Storage::disk('public')->allFiles())->toBe([]);
});

it('skips the thumbnail instead of decoding an oversized picture', function (): void {
    $path = 'uploads/huge.png';
    Storage::disk('public')->put($path, UploadedFile::fake()->image('huge.png', 4100, 4100)->get());

    expect(app(MediaStorageService::class)->makeThumbnail($path))->toBeFalse();
});
