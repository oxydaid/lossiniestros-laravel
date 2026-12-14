<?php

use App\Models\GalleryItem;
use App\Models\Story;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    Storage::fake('public');
});

function upload(string $name): string
{
    Storage::disk('public')->put("uploads/{$name}", 'x');

    return "/storage/uploads/{$name}";
}

it('rejects guests', function (): void {
    $this->post(route('admin.ssrp.store'), [])->assertRedirect(route('login'));
    $this->post(route('admin.gallery.store'), [])->assertRedirect(route('login'));
});

it('validates story panels', function (array $panels, string $error): void {
    $this->actingAs(User::factory()->create())
        ->post(route('admin.ssrp.store'), ['title' => 'Ep 1', 'panels' => $panels])
        ->assertSessionHasErrors($error);

    expect(Story::count())->toBe(0);
})->with([
    'no panels' => [[], 'panels'],
    'no image' => [[['image_url' => '', 'text' => 'hi']], 'panels.0.image_url'],
    'script url' => [[['image_url' => 'javascript:alert(1)']], 'panels.0.image_url'],
    'too many' => [array_fill(0, 61, ['image_url' => '/a.webp']), 'panels'],
]);

it('creates, shows, updates and deletes a story, keeping images still in use', function (): void {
    $first = upload('first.webp');
    $shared = upload('shared.webp');
    GalleryItem::create(['title' => 'Foto', 'image_url' => $shared]);
    $this->actingAs(User::factory()->create());

    $this->post(route('admin.ssrp.store'), [
        'title' => 'Ep 1',
        'story_date' => '2026-12-01',
        'participants' => '',
        'narrative' => '',
        'panels' => [['image_url' => $first, 'text' => ''], ['image_url' => $shared, 'text' => '/me masuk']],
    ])->assertSessionHasNoErrors();
    $story = Story::sole();

    $this->get(route('ssrp.show', $story))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Ssrp/Show')
        ->where('story.story_date', '2026-12-01')
        ->has('story.panels', 2));
    $this->get(route('ssrp.index'))->assertInertia(fn (Assert $page) => $page
        ->where('stories.0.panel_count', 2)
        ->where('stories.0.cover_url', $first));
    $this->get(route('sitemap'))->assertSee("/ssrp/{$story->id}", false);

    $this->put(route('admin.ssrp.update', $story), [
        'title' => 'Ep 1b',
        'panels' => [['image_url' => $shared, 'text' => '']],
    ])->assertSessionHasNoErrors();
    Storage::disk('public')->assertMissing('uploads/first.webp');

    $this->delete(route('admin.ssrp.destroy', $story));
    expect(Story::count())->toBe(0);
    Storage::disk('public')->assertExists('uploads/shared.webp');
});

it('orders episodes newest first with neighbours', function (): void {
    $make = fn (string $title, ?string $date) => Story::create([
        'title' => $title,
        'story_date' => $date,
        'participants' => '',
        'narrative' => '',
        'panels' => [['image_url' => '/a.webp', 'text' => '']],
    ]);
    $undated = $make('Undated', null);
    $old = $make('Old', '2025-01-01');
    $new = $make('New', '2026-01-01');

    $this->get(route('ssrp.show', $old))->assertInertia(fn (Assert $page) => $page
        ->where('previous.id', $undated->id)
        ->where('next.id', $new->id));
});

it('creates, filters and deletes gallery photos', function (): void {
    $url = upload('photo.webp');
    $this->actingAs(User::factory()->create());

    $this->post(route('admin.gallery.store'), ['title' => 'Meet', 'image_url' => $url, 'category' => 'Event'])
        ->assertSessionHasNoErrors();
    GalleryItem::create(['title' => 'Other', 'image_url' => '/b.webp', 'category' => 'Ops']);

    $this->get(route('gallery.index', ['category' => 'Event']))->assertInertia(fn (Assert $page) => $page
        ->component('Gallery/Index')
        ->has('items.data', 1)
        ->where('categories', ['Event', 'Ops']));

    $this->delete(route('admin.gallery.destroy', GalleryItem::where('title', 'Meet')->sole()));
    Storage::disk('public')->assertMissing('uploads/photo.webp');
});
