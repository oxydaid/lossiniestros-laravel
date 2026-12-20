<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

it('shows the themed page for unknown URLs', function (): void {
    $this->get('/tidak-ada-halaman-ini')
        ->assertNotFound()
        ->assertInertia(fn (Assert $page) => $page->component('Error')->where('status', 404)->has('site'));
});

it('shows the themed page when a member opens the admin area', function (): void {
    $this->actingAs(User::factory()->create(['role' => 'member']))
        ->get(route('admin.dashboard'))
        ->assertForbidden()
        ->assertInertia(fn (Assert $page) => $page->component('Error')->where('status', 403));
});

it('keeps JSON answers as JSON', function (): void {
    $this->getJson('/tidak-ada-halaman-ini')->assertNotFound()->assertJsonMissingPath('component');
});
