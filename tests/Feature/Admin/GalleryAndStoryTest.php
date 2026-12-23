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
        ->where('stories.data.0.panel_count', 2)
        ->where('stories.data.0.cover_url', $first));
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
        ->where('next.id', $new->id)
        ->where('story.chapter', 2));
});

it('lists stories newest first or from chapter 1, searchable and paged', function (): void {
    foreach (range(1, 14) as $n) {
        Story::create([
            'title' => $n === 3 ? 'Perampokan Bank' : "Episode {$n}",
            'story_date' => sprintf('2026-01-%02d', $n),
            'participants' => '',
            'narrative' => '',
            'panels' => [['image_url' => "/{$n}.webp", 'text' => '']],
        ]);
    }

    $this->get(route('ssrp.index'))->assertInertia(fn (Assert $page) => $page
        ->has('stories.data', 12)
        ->where('stories.data.0.chapter', 14)
        ->where('stories.last_page', 2));
    $this->get(route('ssrp.index', ['order' => 'oldest']))->assertInertia(fn (Assert $page) => $page
        ->where('stories.data.0.chapter', 1)
        ->where('stories.data.11.chapter', 12));
    $this->get(route('ssrp.index', ['order' => 'oldest', 'page' => 2]))->assertInertia(fn (Assert $page) => $page
        ->has('stories.data', 2)
        ->where('stories.data.0.chapter', 13));
    // A search keeps the real chapter number instead of renumbering the result.
    $this->get(route('ssrp.index', ['q' => 'bank']))->assertInertia(fn (Assert $page) => $page
        ->has('stories.data', 1)
        ->where('stories.data.0.chapter', 3));
    $this->get(route('ssrp.index', ['q' => '%']))->assertInertia(fn (Assert $page) => $page->has('stories.data', 0));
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

    $this->get(route('gallery.index', ['q' => 'meet']))->assertInertia(fn (Assert $page) => $page
        ->has('items.data', 1)
        ->where('q', 'meet'));

    $this->delete(route('admin.gallery.destroy', GalleryItem::where('title', 'Meet')->sole()));
    Storage::disk('public')->assertMissing('uploads/photo.webp');
});

it('keeps a top and a bottom chatlog per panel', function (): void {
    $this->actingAs(User::factory()->create());

    $this->post(route('admin.ssrp.store'), [
        'title' => 'Ep 1',
        'panels' => [
            ['image_url' => '/a.webp', 'text' => 'Kanata says: halo', 'text_bottom' => '/me pergi', 'chat_scale' => 50],
            ['image_url' => '/b.webp', 'text' => ''],
        ],
    ])->assertSessionHasNoErrors();

    expect(Story::sole()->panels)->toBe([
        ['image_url' => '/a.webp', 'text' => 'Kanata says: halo', 'text_bottom' => '/me pergi', 'chat_scale' => 50],
        ['image_url' => '/b.webp', 'text' => '', 'text_bottom' => '', 'chat_scale' => 100],
    ]);
    $this->post(route('admin.ssrp.store'), [
        'title' => 'Ep 2',
        'panels' => [['image_url' => '/a.webp', 'chat_scale' => 200], ['image_url' => '/b.webp', 'chat_scale' => 85], ['image_url' => '/c.webp', 'chat_scale' => 40]],
    ])->assertSessionHasErrors(['panels.0.chat_scale', 'panels.1.chat_scale', 'panels.2.chat_scale']);
});

it('hides a photo from the public gallery without deleting it', function (): void {
    $this->actingAs(User::factory()->create());
    $this->post(route('admin.gallery.store'), ['title' => 'Rahasia', 'image_url' => '/r.webp', 'category' => 'Ops'])->assertSessionHasNoErrors();
    $this->post(route('admin.gallery.store'), ['title' => 'Publik', 'image_url' => '/p.webp', 'category' => 'Event'])->assertSessionHasNoErrors();
    $hidden = GalleryItem::query()->where('title', 'Rahasia')->sole();
    expect($hidden->is_visible)->toBeTrue();

    $this->put(route('admin.gallery.update', $hidden), ['title' => 'Rahasia', 'image_url' => '/r.webp', 'category' => 'Ops', 'is_visible' => false])
        ->assertSessionHasNoErrors();

    $this->get(route('gallery.index'))->assertInertia(fn (Assert $page) => $page
        ->has('items.data', 1)
        ->where('items.data.0.title', 'Publik')
        ->where('categories', ['Event']));
    $this->get(route('admin.gallery.index'))->assertInertia(fn (Assert $page) => $page->has('items', 2));
});
