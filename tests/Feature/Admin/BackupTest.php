<?php

use App\Models\Division;
use App\Models\GalleryItem;
use App\Models\LeaveRequest;
use App\Models\Member;
use App\Models\Rank;
use App\Models\RecruitmentApplication;
use App\Models\Story;
use App\Models\User;
use App\Services\BackupService;
use App\Services\SiteContentService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    Cache::flush();
    Storage::fake('public');
});

/**
 * @return array<string, mixed>
 */
function vercelBackup(): array
{
    $blob = 'https://abc123.public.blob.vercel-storage.com/los-siniestros/boss-xyz.webp';

    return [
        'schemaVersion' => 1,
        'exportedAt' => '2026-12-13T10:00:00.000Z',
        'sourceBrand' => "THE BRANDALL'S 94TH",
        'data' => [
            'siteContent' => [
                'brand' => ['name' => "THE BRANDALL'S 94TH", 'shortName' => 'TB94', 'logoUrl' => $blob],
                'identity' => ['eyebrow' => 'Identitas dari backup'],
                'theme' => ['gold' => '#ff0000'],
                'unknownSection' => ['x' => 1],
            ],
            'divisions' => [['id' => 7, 'name' => 'High Command', 'description' => 'Top', 'display_order' => 1]],
            'ranks' => [['id' => 3, 'name' => 'Boss', 'hierarchy_level' => 1, 'description' => '']],
            'members' => [[
                'id' => 42,
                'ic_name' => 'Tommy',
                'avatar_url' => $blob,
                'division' => 'High Command',
                'rank' => 'Boss',
                'bio' => "![foto]({$blob})",
                'is_high_command' => true,
                'display_order' => 1,
                'status' => 'Active',
                'created_at' => 'Sat Nov 28 2026 04:18:34 GMT+0000 (Coordinated Universal Time)',
                'updated_at' => 'not a date',
            ]],
            'gallery' => [['id' => 1, 'title' => 'Foto', 'image_url' => 'https://i.imgur.com/a.jpeg', 'category' => '', 'taken_at' => '']],
            'stories' => [['id' => 5, 'title' => 'Ep 1', 'story_date' => '2026-12-01', 'participants' => '', 'narrative' => '', 'panels' => [['image_url' => '/a.webp', 'text' => '']]]],
            'applications' => [['id' => 2, 'ic_name' => 'Rookie', 'ooc_age' => 19, 'discord_tag' => 'rookie', 'status' => 'nonsense']],
        ],
    ];
}

it('restores a Vercel backup, keeping ids and copying Vercel Blob pictures', function (): void {
    Http::fake([
        '*.public.blob.vercel-storage.com/*' => Http::response(UploadedFile::fake()->image('a.webp')->getContent(), 200, ['Content-Type' => 'image/webp']),
    ]);
    Member::factory()->create(['ic_name' => 'Old member']);

    $result = app(BackupService::class)->restore(vercelBackup(), 'full', importMedia: true);

    expect($result['counts']['members'])->toBe(1)
        ->and($result['media'])->toBe(['copied' => 1, 'failed' => []]);
    Http::assertSentCount(1);
    Http::assertNotSent(fn ($request) => str_contains($request->url(), 'imgur'));

    $member = Member::sole();
    expect($member->id)->toBe(42)
        ->and($member->avatar_url)->toStartWith('/storage/uploads/')
        ->and($member->bio)->toContain($member->avatar_url)
        ->and($member->created_at->toDateTimeString())->toBe('2026-11-28 04:18:34');
    Storage::disk('public')->assertExists('uploads/'.basename($member->avatar_url));

    expect(Division::sole()->id)->toBe(7)
        ->and(Rank::sole()->name)->toBe('Boss')
        ->and(GalleryItem::sole()->taken_at)->toBeNull()
        ->and(Story::sole()->panels)->toBe([['image_url' => '/a.webp', 'text' => '']])
        ->and(Story::sole())->cover_url->toBe('/a.webp')->panel_count->toBe(1)
        ->and(RecruitmentApplication::sole()->status)->toBe('pending');

    $content = app(SiteContentService::class)->getContent();
    expect($content['brand']['logoUrl'])->toBe($member->avatar_url)
        ->and($content['theme']['gold'])->toBe('#ff0000')
        ->and($content)->not->toHaveKey('unknownSection');
});

it('gives chosen sections the built-in text but takes their pictures from the backup', function (): void {
    app(SiteContentService::class)->updateContent(['brand' => ['name' => 'OLD NAME']]);

    app(BackupService::class)->restore(vercelBackup(), 'content-only', defaultText: ['brand']);

    $content = app(SiteContentService::class)->getContent();
    expect($content['brand']['name'])->toBe(config('faction.default_content.brand.name'))
        ->and($content['brand']['logoUrl'])->toBe(vercelBackup()['data']['siteContent']['brand']['logoUrl'])
        ->and($content['identity']['eyebrow'])->toBe('Identitas dari backup');
});

it('round-trips its own export', function (): void {
    Member::factory()->count(2)->create();
    GalleryItem::create(['title' => 'Foto', 'image_url' => '/a.webp', 'taken_at' => '2026-12-01']);
    $service = app(BackupService::class);
    $export = json_decode((string) json_encode($service->export()), true);

    Member::query()->delete();
    $service->restore($export);

    expect(Member::count())->toBe(2)
        ->and(GalleryItem::sole()->taken_at?->toDateString())->toBe('2026-12-01');
});

it('refuses a full restore when a table is missing, changing nothing', function (): void {
    Member::factory()->create();
    $backup = vercelBackup();
    unset($backup['data']['members']);

    expect(fn () => app(BackupService::class)->restore($backup))->toThrow(InvalidArgumentException::class);
    expect(Member::count())->toBe(1);
});

it('lets admins download and restore through the panel', function (): void {
    $admin = User::factory()->create();
    Member::factory()->create(['ic_name' => 'Exported']);

    $download = $this->actingAs($admin)->get(route('admin.backup.download'))->assertOk();
    expect(json_decode($download->streamedContent(), true)['data']['members'][0]['ic_name'])->toBe('Exported');

    $file = UploadedFile::fake()->createWithContent('backup.json', (string) json_encode(vercelBackup()));
    $this->post(route('admin.backup.restore'), ['file' => $file, 'mode' => 'full', 'import_media' => false])
        ->assertSessionHasNoErrors();
    expect(Member::sole()->ic_name)->toBe('Tommy');

    $bad = UploadedFile::fake()->createWithContent('backup.json', '{"schemaVersion":2}');
    $this->post(route('admin.backup.restore'), ['file' => $bad, 'mode' => 'full'])
        ->assertSessionHasErrors('file');
});

it('shows the dashboard with counts', function (): void {
    Member::factory()->count(2)->create();
    Member::factory()->inactive()->create();
    RecruitmentApplication::factory()->create();

    $this->withoutVite()
        ->actingAs(User::factory()->create())
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Admin/Dashboard')
            ->where('stats.members.Active', 2)
            ->where('stats.applications.pending', 1)
            ->has('latestApplications', 1));
});

it('carries leave notices through a backup', function (): void {
    $leave = LeaveRequest::factory()->create(['member_name' => 'Alex Mukidi', 'reason' => 'Acara keluarga']);
    $service = app(BackupService::class);
    $export = json_decode((string) json_encode($service->export()), true);

    LeaveRequest::query()->delete();
    $service->restore($export);

    expect(LeaveRequest::sole()->only(['id', 'member_name', 'reason']))
        ->toBe(['id' => $leave->id, 'member_name' => 'Alex Mukidi', 'reason' => 'Acara keluarga']);
});
