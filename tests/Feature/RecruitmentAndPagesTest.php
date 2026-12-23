<?php

use App\Models\Member;
use App\Models\RecruitmentApplication;
use App\Models\User;
use App\Services\SiteContentService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;

const WEBHOOK = 'https://discord.com/api/webhooks/123/secret-token';

beforeEach(function (): void {
    Cache::flush();
    $this->withoutVite();
});

function application(array $overrides = []): array
{
    return [
        'ic_name' => 'Rookie Valdez',
        'ooc_age' => 20,
        'discord_tag' => 'rookie#1',
        'whatsapp' => '0812-3456-7890',
        'active_hours' => '19-23 WIB',
        'rp_experience' => '',
        'reason' => 'Ingin bergabung.',
        ...$overrides,
    ];
}

it('stores an application and notifies Discord after the response', function (): void {
    $this->withoutDefer();
    Http::fake([WEBHOOK => Http::response(null, 204)]);
    app(SiteContentService::class)->updateContent(['joinModal' => ['discordWebhookUrl' => WEBHOOK]]);

    $this->post(route('recruitment.store'), application())->assertSessionHasNoErrors()->assertRedirect();

    expect(RecruitmentApplication::sole()->status)->toBe('pending');
    Http::assertSent(fn ($request) => $request->url() === WEBHOOK
        && $request['embeds'][0]['fields'][0]['value'] === 'Rookie Valdez');
});

it('requires a valid WhatsApp number and stores it with the country code', function (): void {
    $this->post(route('recruitment.store'), application(['whatsapp' => '']))->assertSessionHasErrors('whatsapp');
    $this->post(route('recruitment.store'), application(['whatsapp' => 'abc']))->assertSessionHasErrors('whatsapp');
    $this->post(route('recruitment.store'), application())->assertSessionHasNoErrors();

    expect(RecruitmentApplication::sole()->whatsapp)->toBe('6281234567890');
});

it('drops bot submissions and throttles repeated ones', function (): void {
    $this->post(route('recruitment.store'), application(['hp_check' => 'bot']))->assertSessionHasErrors('hp_check');
    expect(RecruitmentApplication::count())->toBe(0);

    // The bot attempt above already used one of the three hourly tries.
    foreach (range(1, 2) as $i) {
        $this->post(route('recruitment.store'), application(['ic_name' => "Rookie {$i}"]))->assertSessionHasNoErrors();
    }
    $this->post(route('recruitment.store'), application())->assertSessionHasErrors('ic_name');
    expect(RecruitmentApplication::count())->toBe(2);
});

it('lets admins review and delete applications', function (): void {
    $application = RecruitmentApplication::factory()->create();
    $this->actingAs(User::factory()->create());

    $this->get(route('admin.recruitment.index', ['status' => 'pending']))
        ->assertInertia(fn (Assert $page) => $page->component('Admin/Recruitment')->has('applications.data', 1));

    $this->put(route('admin.recruitment.update', $application), ['status' => 'hired'])->assertSessionHasErrors('status');
    $this->put(route('admin.recruitment.update', $application), ['status' => 'accepted', 'admin_notes' => 'OK'])
        ->assertSessionHasNoErrors();
    expect($application->fresh()->status)->toBe('accepted');

    $this->delete(route('admin.recruitment.destroy', $application))->assertRedirect();
    expect(RecruitmentApplication::count())->toBe(0);
});

it('never sends the webhook URL to visitors', function (): void {
    app(SiteContentService::class)->updateContent(['joinModal' => ['discordWebhookUrl' => WEBHOOK]]);

    $this->get(route('home'))->assertOk()->assertDontSee('secret-token', false);
    $this->get(route('rules'))->assertOk()->assertDontSee('secret-token', false);
});

it('rejects webhook URLs that are not Discord and colours that are not hex', function (): void {
    $this->actingAs(User::factory()->create())
        ->put(route('admin.content.update'), [
            'joinModal' => ['discordWebhookUrl' => 'http://127.0.0.1/hook'],
            'theme' => ['gold' => 'red;}</style><script>'],
        ])
        ->assertSessionHasErrors(['joinModal.discordWebhookUrl', 'theme.gold']);
});

it('renders the structure and rules pages', function (): void {
    Member::factory()->count(2)->create(['division' => 'Tactical Operations']);

    $this->get(route('structure'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Structure')
        ->where('divisionCounts.Tactical Operations', 2));
    $this->get(route('rules'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Rules')
        ->has('rules.groups'));
});

it('opens the SSRP maker to guests', function (): void {
    $this->get(route('ssrp.maker'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Ssrp/Maker')
        ->has('seo'));
});

it('shows a member profile with its own preview image', function (): void {
    $member = Member::factory()->create(['bio' => '**Tangan kanan** boss.', 'avatar_url' => '/storage/uploads/boss.webp']);
    Member::factory()->create(['division' => $member->division]);

    $this->get(route('members.show', $member))->assertOk()
        ->assertSee('/storage/uploads/boss.webp', false)
        ->assertInertia(fn (Assert $page) => $page
            ->component('Members/Show')
            ->where('member.id', $member->id)
            ->where('seo.description', 'Tangan kanan boss.')
            ->has('colleagues', 1));

    $this->get(route('sitemap'))->assertSee("/members/{$member->id}", false);
    $this->get('/members/999999')->assertNotFound();
});
