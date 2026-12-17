<?php

use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    Cache::flush();
    Storage::fake('public');
});

it('renders content and seo admin pages for authenticated admins', function (): void {
    SiteSetting::factory()->create();
    $admin = User::factory()->create();

    $this->actingAs($admin)
        ->get(route('admin.content'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Content')
            ->has('siteContent.brand')
            ->has('defaultContent.brand')
        );

    $this->actingAs($admin)
        ->get(route('admin.seo'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Seo')
            ->has('seoSettings.siteTitle')
            ->has('defaultSeo.siteTitle')
        );
});

it('updates site content, preserves untouched sections, and deletes orphaned managed images', function (): void {
    SiteSetting::factory()->create();
    $admin = User::factory()->create();

    $logo = UploadedFile::fake()->image('logo.png', 200, 200)->size(50);
    $upload = $this->actingAs($admin)->postJson(route('admin.media.store'), ['image' => $logo]);
    $logoUrl = (string) $upload->json('url');
    $logoFilename = basename($logoUrl);

    $this->actingAs($admin)
        ->put(route('admin.content.update'), [
            'brand' => [
                'shortName' => 'TB94',
                'name' => "THE BRANDALL'S 94TH UPDATED",
                'tagline' => 'Mexican Cartel',
                'logoUrl' => $logoUrl,
                'navJoinText' => 'Join Now',
            ],
        ])
        ->assertRedirect();

    Storage::disk('public')->assertExists("uploads/{$logoFilename}");

    $this->actingAs($admin)
        ->put(route('admin.content.update'), [
            'brand' => [
                'shortName' => 'TB94',
                'name' => "THE BRANDALL'S 94TH",
                'tagline' => 'Mexican Cartel',
                'logoUrl' => '/images/logo-lst.webp',
                'navJoinText' => 'Join The Family',
            ],
        ])
        ->assertRedirect();

    Storage::disk('public')->assertMissing("uploads/{$logoFilename}");
    $stored = SiteSetting::query()->findOrFail('main');
    expect($stored->data['brand']['name'])->toBe("THE BRANDALL'S 94TH")
        ->and($stored->data['seo'])->not->toBeEmpty();
});
