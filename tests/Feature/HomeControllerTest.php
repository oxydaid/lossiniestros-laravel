<?php

use App\Models\Member;
use App\Models\SiteSetting;
use Illuminate\Support\Facades\Cache;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    Cache::flush();
});

it('renders home page with up to four high command members and server-side SEO tags', function (): void {
    SiteSetting::factory()->create();
    Member::factory()->count(5)->sequence(
        fn ($seq) => ['display_order' => $seq->index + 1],
    )->highCommand()->create();
    Member::factory()->create(['is_high_command' => false]);

    $response = $this->get(route('home'));

    $response->assertOk()
        ->assertSee('og:title', false)
        ->assertSee('application/ld+json', false)
        ->assertSee("THE BRANDALL'S 94TH", false)
        ->assertInertia(fn (Assert $page) => $page
            ->component('Home')
            ->has('content.brand')
            ->has('content.hero')
            ->loadDeferredProps(fn (Assert $reload) => $reload
                ->has('highCommand', 4)
                ->where('highCommand.0.display_order', 1)
            )
            ->has('seo.ogImage')
        );
});
