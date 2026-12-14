<?php

use App\Models\SiteSetting;
use Illuminate\Support\Facades\Cache;

beforeEach(function (): void {
    Cache::flush();
});

it('returns sitemap xml with configured canonical base url', function (): void {
    $defaults = config('faction.default_content');
    $defaults['seo']['canonicalBaseUrl'] = 'https://lossiniestros.test';
    SiteSetting::factory()->create(['data' => $defaults]);

    $this->get(route('sitemap'))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/xml; charset=utf-8')
        ->assertSee('<loc>https://lossiniestros.test/</loc>', false)
        ->assertSee('<loc>https://lossiniestros.test/members</loc>', false);
});
