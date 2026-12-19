<?php

use App\Models\LeaveRequest;
use App\Models\Member;
use App\Models\User;
use App\Services\MediaStorageService;
use App\Services\SiteContentService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

const LEAVE_WEBHOOK = 'https://discord.com/api/webhooks/456/leave-token';
const RECRUIT_WEBHOOK = 'https://discord.com/api/webhooks/123/secret-token';

beforeEach(function (): void {
    Cache::flush();
    $this->withoutVite();
    Storage::fake('public');
    Http::fake([LEAVE_WEBHOOK => Http::response(null, 204), 'https://discord.com/api/webhooks/789/down' => Http::response(null, 400)]);
});

function leaveInput(array $overrides = []): array
{
    return ['starts_on' => now()->addDay()->toDateString(), 'ends_on' => now()->addDays(2)->toDateString(), 'reason' => 'Sibuk ada rapat besar di OOC', ...$overrides];
}

function memberUser(): User
{
    return User::factory()->create(['member_id' => Member::factory()->create(['ic_name' => 'Aled Mukidi'])->id]);
}

function setLeaveWebhook(string $url = LEAVE_WEBHOOK): void
{
    app(SiteContentService::class)->updateContent(['leave' => ['discordWebhookUrl' => $url]]);
}

it('sends the notice to its own webhook under the member name', function (): void {
    setLeaveWebhook();
    app(SiteContentService::class)->updateContent(['joinModal' => ['discordWebhookUrl' => RECRUIT_WEBHOOK]]);

    $this->actingAs(memberUser())->post(route('leave.store'), leaveInput(['reason' => 'Rapat']))
        ->assertSessionHasNoErrors()->assertRedirect(route('leave.create'));

    Http::assertSentCount(1);
    Http::assertSent(fn ($request) => $request->url() === LEAVE_WEBHOOK
        && $request['embeds'][0]['title'] === 'Form Perizinan'
        && $request['embeds'][0]['fields'][0]['value'] === 'Aled Mukidi'
        && str_contains($request['embeds'][0]['fields'][1]['value'], 'Desember 2026')
        && $request['embeds'][0]['fields'][2]['value'] === 'Rapat');
});

it('attaches the proof picture to the Discord message', function (): void {
    setLeaveWebhook();

    $this->actingAs(memberUser())
        ->post(route('leave.store'), leaveInput(['proof' => UploadedFile::fake()->image('bukti.png')]))
        ->assertSessionHasNoErrors();

    Http::assertSent(fn ($request) => $request->isMultipart()
        && str_contains($request->body(), 'attachment:\/\/bukti.png')
        && str_contains($request->body(), 'filename="bukti.png"'));
});

it('tells the member when Discord did not take the notice', function (): void {
    $member = memberUser();
    $this->actingAs($member)->post(route('leave.store'), leaveInput())->assertSessionHasErrors('reason');
    Http::assertNothingSent();

    setLeaveWebhook();
    setLeaveWebhook('https://discord.com/api/webhooks/789/down');
    $this->post(route('leave.store'), leaveInput())->assertSessionHasErrors('reason');
});

it('refuses bad dates, missing reasons and non-images', function (array $input, string $field): void {
    setLeaveWebhook();

    $this->actingAs(memberUser())->post(route('leave.store'), leaveInput($input))->assertSessionHasErrors($field);
    Http::assertNothingSent();
})->with([
    'in the past' => [['starts_on' => '2020-01-01'], 'starts_on'],
    'ends before it starts' => [['ends_on' => now()->toDateString()], 'ends_on'],
    'no reason' => [['reason' => ''], 'reason'],
    'a document' => [['proof' => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf')], 'proof'],
]);

it('is for logged-in members only', function (): void {
    $this->get(route('leave.create'))->assertRedirect(route('login'));
    $this->post(route('leave.store'), leaveInput())->assertRedirect(route('login'));
    $this->actingAs(User::factory()->create(['member_id' => null]))->get(route('leave.create'))->assertNotFound();
    $this->actingAs(User::factory()->create(['member_id' => null]))->post(route('leave.store'), leaveInput())->assertForbidden();

    $this->actingAs(memberUser())->get(route('leave.create'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Leave')->where('member.ic_name', 'Aled Mukidi')->where('configured', false));
});

it('keeps the webhook secret and only accepts Discord URLs', function (): void {
    setLeaveWebhook();

    $this->get(route('home'))->assertOk()->assertDontSee('leave-token', false);
    $this->actingAs(User::factory()->create(['role' => 'admin']))
        ->put(route('admin.content.update'), ['leave' => ['discordWebhookUrl' => 'http://127.0.0.1/hook']])
        ->assertSessionHasErrors('leave.discordWebhookUrl');
});

it('keeps a notice in the history only once Discord took it', function (): void {
    $user = memberUser();
    $this->actingAs($user)->post(route('leave.store'), leaveInput())->assertSessionHasErrors('reason');
    expect(LeaveRequest::count())->toBe(0);

    setLeaveWebhook();
    $this->post(route('leave.store'), leaveInput(['reason' => 'Rapat', 'proof' => UploadedFile::fake()->image('bukti.png')]))
        ->assertSessionHasNoErrors();

    $leave = LeaveRequest::sole();
    expect($leave->member_name)->toBe('Aled Mukidi')
        ->and($leave->member_id)->toBe($user->member_id)
        ->and($leave->reason)->toBe('Rapat')
        ->and($leave->proof_url)->toStartWith('/storage/uploads/');

    $filename = basename($leave->proof_url);
    expect(app(MediaStorageService::class)->isReferenced($filename))->toBeTrue();
});

it('shows the history to officers and lets only admins delete', function (): void {
    LeaveRequest::factory()->create(['member_name' => 'Alex Mukidi', 'ends_on' => now()->addDays(3), 'reason' => 'Rapat besar']);
    LeaveRequest::factory()->create(['member_name' => 'Lama Orang', 'starts_on' => '2020-01-01', 'ends_on' => '2020-01-02']);
    $leave = LeaveRequest::query()->where('member_name', 'Alex Mukidi')->sole();

    $this->get(route('admin.leaves.index'))->assertRedirect(route('login'));
    $this->actingAs(User::factory()->create(['role' => 'member']))->get(route('admin.leaves.index'))->assertForbidden();

    $this->actingAs(User::factory()->create(['role' => 'officer']));
    $this->get(route('admin.leaves.index'))->assertInertia(fn (Assert $page) => $page
        ->component('Admin/Leaves')->has('leaves.data', 2)->where('leaves.data.0.member_name', 'Lama Orang'));
    $this->get(route('admin.leaves.index', ['when' => 'upcoming']))->assertInertia(fn (Assert $page) => $page
        ->has('leaves.data', 1)->where('leaves.data.0.member_name', 'Alex Mukidi'));
    $this->get(route('admin.leaves.index', ['q' => 'rapat']))->assertInertia(fn (Assert $page) => $page
        ->has('leaves.data', 1)->where('leaves.data.0.member_name', 'Alex Mukidi'));
    $this->delete(route('admin.leaves.destroy', $leave))->assertForbidden();

    $this->actingAs(User::factory()->create(['role' => 'admin']))->delete(route('admin.leaves.destroy', $leave));
    expect(LeaveRequest::count())->toBe(1);
});
