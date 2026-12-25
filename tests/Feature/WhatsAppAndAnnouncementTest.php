<?php

use App\Models\Announcement;
use App\Models\Member;
use App\Models\RecruitmentApplication;
use App\Models\Story;
use App\Models\User;
use App\Services\SiteContentService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;

const GOWA = 'https://gowa.test';

beforeEach(function (): void {
    Cache::flush();
    $this->withoutVite();
    $this->withoutDefer();
    Http::fake([GOWA.'/*' => Http::response(['code' => 'SUCCESS'])]);
    app(SiteContentService::class)->updateContent(['whatsapp' => [
        'baseUrl' => GOWA,
        'username' => 'bot',
        'password' => 'rahasia',
        'deviceId' => 'hp utama',
        'communityId' => '120363000000000001@g.us',
        'groupId' => '120363000000000002@g.us',
    ]]);
});

it('lets an officer publish an announcement to the public page and the WhatsApp community', function (): void {
    $officer = User::factory()->create(['role' => 'officer', 'name' => 'Boss']);

    $this->actingAs($officer)->post(route('admin.announcements.store'), ['title' => 'Rapat Akbar', 'body' => 'Kumpul jam 8.'])
        ->assertSessionHasNoErrors()->assertRedirect();

    expect(Announcement::sole())->title->toBe('Rapat Akbar')->author_name->toBe('Boss');
    Http::assertSent(fn ($request) => $request->url() === GOWA.'/send/message'
        && $request->hasHeader('Authorization', 'Basic '.base64_encode('bot:rahasia'))
        && $request->hasHeader('X-Device-Id', 'hp%20utama')
        && $request['phone'] === '120363000000000001@g.us'
        && str_starts_with($request['message'], "*Rapat Akbar*\n\nKumpul jam 8."));
    auth()->logout();
    $this->get(route('announcements.index'))->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Announcements/Index')->where('announcements.data.0.title', 'Rapat Akbar'));
});

it('keeps announcements away from members and authors', function (string $role): void {
    $this->actingAs(User::factory()->create(['role' => $role]))
        ->post(route('admin.announcements.store'), ['title' => 'X', 'body' => 'Y'])
        ->assertForbidden();

    expect(Announcement::count())->toBe(0);
    Http::assertNothingSent();
})->with(['member', 'author']);

it('lets an author write stories and upload photos but nothing else', function (): void {
    $author = User::factory()->create(['role' => 'author']);
    $story = Story::query()->create(['title' => 'Cerita', 'participants' => '', 'narrative' => '', 'panels' => [['image_url' => '/a.webp', 'text' => '']]]);

    $this->actingAs($author)->get(route('admin.ssrp.index'))->assertOk();
    $this->get(route('admin.gallery.index'))->assertOk();
    $this->delete(route('admin.ssrp.destroy', $story))->assertForbidden();
    $this->get(route('admin.recruitment.index'))->assertForbidden();
    $this->get(route('admin.leaves.index'))->assertForbidden();

    $this->assertModelExists($story);
});

it('sends a leave notice to the group tagging everyone, even without a Discord webhook', function (): void {
    $user = User::factory()->create(['role' => 'member', 'member_id' => Member::factory()->create(['ic_name' => 'Aled'])->id]);

    $this->actingAs($user)->post(route('leave.store'), [
        'starts_on' => now()->addDay()->toDateString(),
        'ends_on' => now()->addDay()->toDateString(),
        'reason' => 'Rapat OOC',
    ])->assertSessionHasNoErrors()->assertRedirect(route('leave.create'));

    $this->assertDatabaseHas('leave_requests', ['member_name' => 'Aled']);
    Http::assertSent(fn ($request) => $request['phone'] === '120363000000000002@g.us'
        && $request['mentions'] === ['@everyone']
        && str_contains($request['message'], 'Nama: Aled')
        && str_contains($request['message'], 'khusus officer')
        && str_contains($request['message'], route('admin.leaves.index')));
});

it('tells the group about a new application with the officer link', function (): void {
    $this->post(route('recruitment.store'), [
        'ic_name' => 'Rookie', 'ooc_age' => 20, 'discord_tag' => 'rookie#1', 'whatsapp' => '0812-3456-7890', 'reason' => 'Ingin gabung.',
    ])->assertSessionHasNoErrors();

    Http::assertSent(fn ($request) => $request['phone'] === '120363000000000002@g.us'
        && $request['mentions'] === ['@everyone']
        && str_contains($request['message'], 'Nama IC: Rookie')
        && str_contains($request['message'], route('admin.recruitment.index')));
});

it('messages the applicant a signed status link when the status changes, and only then', function (): void {
    $application = RecruitmentApplication::factory()->create(['ic_name' => 'Rookie', 'whatsapp' => '6281234567890']);
    $this->actingAs(User::factory()->create(['role' => 'officer']));

    $this->put(route('admin.recruitment.update', $application), ['status' => 'interview'])->assertRedirect();
    $this->put(route('admin.recruitment.update', $application), ['status' => 'interview', 'admin_notes' => 'catatan'])->assertRedirect();

    Http::assertSentCount(1);
    $link = null;
    Http::assertSent(function ($request) use (&$link): bool {
        preg_match('#https?://\S+#', $request['message'], $match);
        $link = $match[0] ?? null;

        return $request['phone'] === '6281234567890' && str_contains($request['message'], '*Interview*');
    });
    auth()->logout();
    $this->get($link)->assertOk()->assertInertia(fn (Assert $page) => $page->component('Recruitment/Status')
        ->where('application.status', 'interview')->missing('application.admin_notes'));
    $this->get(route('recruitment.show', $application))->assertForbidden();
});

it('keeps the saved GoWA password when the field is left blank and never shows it', function (): void {
    $admin = User::factory()->create();

    $this->actingAs($admin)->put(route('admin.content.update'), ['whatsapp' => ['username' => 'bot2', 'password' => '']])
        ->assertSessionHasNoErrors();

    $whatsapp = app(SiteContentService::class)->getContent()['whatsapp'];
    expect($whatsapp)->username->toBe('bot2')->password->toBe('rahasia');
    $this->get(route('admin.integrations'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('integrations.whatsapp.password', '')->where('hasWhatsappPassword', true));
    $this->get(route('admin.content'))->assertInertia(fn (Assert $page) => $page->missing('siteContent.whatsapp'));
    expect(app(SiteContentService::class)->getPublicContent())->not->toHaveKey('whatsapp');
});

it('rejects a malformed group id', function (): void {
    $this->actingAs(User::factory()->create())
        ->put(route('admin.content.update'), ['whatsapp' => ['groupId' => '628123']])
        ->assertSessionHasErrors('whatsapp.groupId');
});

it('keeps officers off the integrations page', function (): void {
    $this->actingAs(User::factory()->create(['role' => 'officer']))->get(route('admin.integrations'))->assertForbidden();
});
