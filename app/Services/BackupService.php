<?php

namespace App\Services;

use App\Models\Division;
use App\Models\GalleryItem;
use App\Models\LeaveRequest;
use App\Models\Member;
use App\Models\Rank;
use App\Models\RecruitmentApplication;
use App\Models\Story;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Export and restore the whole faction in the same JSON format the Vercel site uses (schemaVersion 1),
 * so a backup taken on either site can be restored on the other.
 */
class BackupService
{
    public const SCHEMA_VERSION = 1;

    public const MODES = ['full', 'content-only'];

    private const TABLES = ['divisions', 'ranks', 'members', 'gallery', 'stories', 'applications'];

    /**
     * Only Vercel Blob is downloaded: it disappears with the Vercel project, and a fixed host keeps
     * an uploaded backup from making the server fetch internal addresses.
     */
    private const IMPORTABLE_MEDIA = '#https://[a-z0-9-]+\.public\.blob\.vercel-storage\.com/[^\s"\'<>()\\\\]+#i';

    /** Content keys holding pictures; with defaultText these still come from the backup. */
    private const IMAGE_KEY = '/(image|logo)Url$/i';

    public function __construct(
        private readonly SiteContentService $siteContent,
        private readonly OrganizationLookupService $lookups,
        private readonly MediaStorageService $media,
    ) {}

    /**
     * @return array{schemaVersion: int, exportedAt: string, sourceBrand: string, data: array<string, mixed>}
     */
    public function export(): array
    {
        $content = $this->siteContent->getContent();

        return [
            'schemaVersion' => self::SCHEMA_VERSION,
            'exportedAt' => now()->toIso8601String(),
            'sourceBrand' => (string) data_get($content, 'brand.name', ''),
            'data' => [
                'siteContent' => $content,
                'divisions' => Division::query()->orderBy('id')->get(['id', 'name', 'description', 'display_order'])->toArray(),
                'ranks' => Rank::query()->orderBy('id')->get(['id', 'name', 'hierarchy_level', 'description'])->toArray(),
                'members' => Member::query()->orderBy('id')->get()->toArray(),
                'gallery' => GalleryItem::query()->orderBy('id')->get()->map(fn (GalleryItem $item): array => [
                    'id' => $item->id,
                    'title' => $item->title,
                    'image_url' => $item->image_url,
                    'category' => $item->category,
                    'taken_at' => $item->taken_at?->toDateString() ?? '',
                    'is_visible' => $item->is_visible,
                ])->all(),
                'stories' => Story::query()->orderBy('id')->get()->map(fn (Story $story): array => [
                    'id' => $story->id,
                    'title' => $story->title,
                    'story_date' => $story->story_date?->toDateString() ?? '',
                    'participants' => $story->participants,
                    'narrative' => $story->narrative,
                    'panels' => $story->panels,
                ])->all(),
                'applications' => RecruitmentApplication::query()->orderBy('id')->get()->toArray(),
                'leaves' => LeaveRequest::query()->orderBy('id')->get()->toArray(),
                // Optional on restore: older backups and the Vercel site do not have it.
                'treasury' => [
                    'weeks' => DB::table('treasury_weeks')->orderBy('id')->get()->all(),
                    'deposits' => DB::table('treasury_deposits')->orderBy('id')->get()->all(),
                    'transactions' => DB::table('treasury_transactions')->orderBy('id')->get()->all(),
                ],
            ],
        ];
    }

    /**
     * Summary shown before a restore is confirmed.
     *
     * @param  array<string, mixed>  $backup
     * @return array{sourceBrand: string, exportedAt: string, counts: array<string, int>}
     */
    public function summarize(array $backup): array
    {
        $data = $this->validatedData($backup);

        return [
            'sourceBrand' => (string) ($backup['sourceBrand'] ?? data_get($data, 'siteContent.brand.name', '')),
            'exportedAt' => (string) ($backup['exportedAt'] ?? ''),
            'counts' => collect(self::TABLES)->mapWithKeys(fn (string $key): array => [
                $key => is_array($data[$key] ?? null) ? count($data[$key]) : 0,
            ])->all(),
        ];
    }

    /**
     * @param  array<string, mixed>  $backup
     * @param  list<string>  $defaultText  content sections that get the built-in text (pictures still come from the backup)
     * @return array{mode: string, counts: array<string, int>, media: array{copied: int, failed: list<string>}}
     */
    public function restore(array $backup, string $mode = 'full', bool $importMedia = false, array $defaultText = []): array
    {
        if (! in_array($mode, self::MODES, true)) {
            throw new InvalidArgumentException('Mode restore tidak dikenal.');
        }

        $data = $this->validatedData($backup);
        if ($mode === 'full') {
            foreach (self::TABLES as $key) {
                if (! is_array($data[$key] ?? null)) {
                    throw new InvalidArgumentException("Backup tidak lengkap: data \"{$key}\" tidak ada. Full restore dibatalkan.");
                }
            }
        } else {
            $data = ['siteContent' => $data['siteContent']];
        }

        $media = ['copied' => 0, 'failed' => []];
        if ($importMedia) {
            [$data, $media] = $this->importMedia($data);
        }

        /** @var array<string, mixed> $content */
        $content = $data['siteContent'];
        $content = $this->useDefaultText($content, $defaultText);
        $counts = array_fill_keys(self::TABLES, 0);

        DB::transaction(function () use ($mode, $data, $content, &$counts): void {
            $this->siteContent->replaceContent($content);

            if ($mode === 'full') {
                $counts = $this->replaceTables($data);
                // A backup without the books leaves the current ones alone.
                if (is_array($data['treasury'] ?? null)) {
                    $this->replaceTreasury($data['treasury']);
                }
                if (is_array($data['leaves'] ?? null)) {
                    $this->replaceLeaves($data['leaves']);
                }
            }
        });

        $this->lookups->forgetAllCaches();
        $this->siteContent->forgetHighCommandCache();

        return ['mode' => $mode, 'counts' => $counts, 'media' => $media];
    }

    /**
     * @param  array<string, mixed>  $backup
     * @return array<string, mixed>
     */
    private function validatedData(array $backup): array
    {
        if (($backup['schemaVersion'] ?? null) !== self::SCHEMA_VERSION || ! is_array($backup['data'] ?? null)) {
            throw new InvalidArgumentException('Format atau versi backup tidak didukung (wajib schemaVersion: 1).');
        }

        /** @var array<string, mixed> $data */
        $data = $backup['data'];
        if (! is_array($data['siteContent'] ?? null)) {
            throw new InvalidArgumentException('Data siteContent tidak ditemukan di dalam file backup.');
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, int>
     */
    private function replaceTables(array $data): array
    {
        $rows = [
            'divisions' => $this->rows($data['divisions'], fn (array $r, int $id): array => [
                'id' => $id,
                'name' => $this->text($r['name'] ?? '', 120) ?: "Division {$id}",
                'description' => (string) ($r['description'] ?? ''),
                'display_order' => (int) ($r['display_order'] ?? 100),
                'created_at' => now(),
                'updated_at' => now(),
            ]),
            'ranks' => $this->rows($data['ranks'], fn (array $r, int $id): array => [
                'id' => $id,
                'name' => $this->text($r['name'] ?? '', 120) ?: "Rank {$id}",
                'hierarchy_level' => (int) ($r['hierarchy_level'] ?? 100),
                'description' => (string) ($r['description'] ?? ''),
                'created_at' => now(),
                'updated_at' => now(),
            ]),
            'members' => $this->rows($data['members'], fn (array $r, int $id): array => [
                'id' => $id,
                'ic_name' => $this->text($r['ic_name'] ?? '', 120) ?: "Member {$id}",
                'avatar_url' => $this->text($r['avatar_url'] ?? '', 500),
                'division' => $this->text($r['division'] ?? '', 120),
                'rank' => $this->text($r['rank'] ?? '', 120),
                'bio' => (string) ($r['bio'] ?? ''),
                'is_high_command' => (bool) ($r['is_high_command'] ?? false),
                'display_order' => max(0, (int) ($r['display_order'] ?? 100)),
                'status' => in_array($r['status'] ?? '', ['Active', 'Inactive', 'Retired'], true) ? $r['status'] : 'Active',
                'created_at' => $this->timestamp($r['created_at'] ?? null),
                'updated_at' => $this->timestamp($r['updated_at'] ?? null),
            ]),
            'gallery' => $this->rows($data['gallery'], fn (array $r, int $id): array => [
                'id' => $id,
                'title' => $this->text($r['title'] ?? '', 160) ?: "Photo {$id}",
                'image_url' => $this->text($r['image_url'] ?? '', 500),
                'category' => $this->text($r['category'] ?? '', 80),
                'taken_at' => $this->timestamp($r['taken_at'] ?? null, now: false)?->toDateString(),
                // Older backups have no flag: everything was shown then.
                'is_visible' => (bool) ($r['is_visible'] ?? true),
                'created_at' => now(),
                'updated_at' => now(),
            ]),
            'stories' => $this->rows($data['stories'], fn (array $r, int $id): array => [
                'id' => $id,
                'cover_url' => $this->text(array_values(is_array($r['panels'] ?? null) ? $r['panels'] : [])[0]['image_url'] ?? '', 500),
                'panel_count' => is_array($r['panels'] ?? null) ? count($r['panels']) : 0,
                'title' => $this->text($r['title'] ?? '', 160) ?: "Story {$id}",
                'story_date' => $this->timestamp($r['story_date'] ?? null, now: false)?->toDateString(),
                'participants' => $this->text($r['participants'] ?? '', 500),
                'narrative' => (string) ($r['narrative'] ?? ''),
                'panels' => json_encode(array_values(is_array($r['panels'] ?? null) ? $r['panels'] : []), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                'created_at' => now(),
                'updated_at' => now(),
            ]),
            'applications' => $this->rows($data['applications'], fn (array $r, int $id): array => [
                'id' => $id,
                'ic_name' => $this->text($r['ic_name'] ?? '', 80) ?: "Applicant {$id}",
                'ooc_age' => is_numeric($r['ooc_age'] ?? null) ? min(255, max(0, (int) $r['ooc_age'])) : null,
                'discord_tag' => $this->text($r['discord_tag'] ?? '', 80),
                'whatsapp' => $this->text($r['whatsapp'] ?? '', 20),
                'active_hours' => $this->text($r['active_hours'] ?? '', 120),
                'rp_experience' => (string) ($r['rp_experience'] ?? ''),
                'reason' => (string) ($r['reason'] ?? ''),
                'status' => in_array($r['status'] ?? '', RecruitmentApplication::STATUSES, true) ? $r['status'] : 'pending',
                'admin_notes' => (string) ($r['admin_notes'] ?? ''),
                'created_at' => $this->timestamp($r['created_at'] ?? null),
                'updated_at' => $this->timestamp($r['updated_at'] ?? null),
            ]),
        ];

        $tables = [
            'divisions' => (new Division)->getTable(),
            'ranks' => (new Rank)->getTable(),
            'members' => (new Member)->getTable(),
            'gallery' => (new GalleryItem)->getTable(),
            'stories' => (new Story)->getTable(),
            'applications' => (new RecruitmentApplication)->getTable(),
        ];

        $accountOwners = DB::table($tables['members'])
            ->whereIn('id', DB::table('users')->whereNotNull('member_id')->select('member_id'))
            ->pluck('ic_name', 'id');

        $counts = [];
        foreach ($tables as $key => $table) {
            // Query builder, not Eloquent: the model observers would delete the uploads the new rows still use.
            DB::table($table)->delete();
            foreach (array_chunk($rows[$key], 200) as $chunk) {
                DB::table($table)->insert($chunk);
            }
            $counts[$key] = count($rows[$key]);
        }

        // An account stays only if its id still belongs to the same character, never to someone else.
        $restoredNames = DB::table($tables['members'])->pluck('ic_name', 'id');
        $stale = $accountOwners->filter(fn (string $name, int $id): bool => $restoredNames->get($id) !== $name)->keys();
        DB::table('users')->whereIn('member_id', $stale)->delete();

        return $counts;
    }

    /**
     * @param  array<string, mixed>  $treasury
     */
    private function replaceTreasury(array $treasury): void
    {
        $part = fn (string $key): array => is_array($treasury[$key] ?? null) ? $treasury[$key] : [];
        $numbers = fn (array $r, string ...$keys): array => collect($keys)
            ->mapWithKeys(fn (string $key): array => [$key => max(0, (int) (is_scalar($r[$key] ?? null) ? $r[$key] : 0))])
            ->all();
        $stamps = fn (array $r): array => [
            'created_at' => $this->timestamp($r['created_at'] ?? null),
            'updated_at' => $this->timestamp($r['updated_at'] ?? null),
        ];

        $tables = [
            'treasury_weeks' => $this->rows($part('weeks'), fn (array $r, int $id): array => [
                'id' => $id,
                'name' => $this->text($r['name'] ?? '', 60) ?: "Minggu {$id}",
                'recap_on' => $this->timestamp($r['recap_on'] ?? null)?->toDateString(),
                ...$numbers($r, 'target_cash', 'target_material', 'target_leather'),
                ...$stamps($r),
            ]),
            'treasury_deposits' => $this->rows($part('deposits'), fn (array $r, int $id): array => [
                'id' => $id,
                'member_id' => filter_var($r['member_id'] ?? null, FILTER_VALIDATE_INT) ?: null,
                'member_name' => $this->text($r['member_name'] ?? '', 120),
                'member_rank' => $this->text($r['member_rank'] ?? '', 120),
                ...$numbers($r, 'week_id', 'target_cash', 'target_material', 'target_leather', 'cash', 'material', 'leather'),
                'note' => $this->text($r['note'] ?? '', 255),
                'edited_by' => $this->text($r['edited_by'] ?? '', 120) ?: null,
                ...$stamps($r),
            ]),
            'treasury_transactions' => $this->rows($part('transactions'), function (array $r, int $id) use ($numbers, $stamps): array {
                $isInventory = ($r['kind'] ?? '') === 'inventory';

                return [
                    'id' => $id,
                    'kind' => $isInventory ? 'inventory' : 'cash',
                    'item' => $isInventory ? $this->text($r['item'] ?? '', 60) : TreasuryService::CASH,
                    'direction' => ($r['direction'] ?? '') === 'out' ? 'out' : 'in',
                    ...$numbers($r, 'amount'),
                    'happened_on' => $this->timestamp($r['happened_on'] ?? null)?->toDateString(),
                    'category' => $this->text($r['category'] ?? '', 60),
                    'description' => $this->text($r['description'] ?? '', 255),
                    'note' => $this->text($r['note'] ?? '', 255),
                    'recorded_by' => $this->text($r['recorded_by'] ?? '', 120),
                    'edited_by' => $this->text($r['edited_by'] ?? '', 120) ?: null,
                    ...$stamps($r),
                ];
            }),
        ];

        // Deposits go with their week (cascade).
        DB::table('treasury_weeks')->delete();
        DB::table('treasury_transactions')->delete();
        foreach ($tables as $table => $rows) {
            foreach (array_chunk($rows, 200) as $chunk) {
                DB::table($table)->insert($chunk);
            }
        }
    }

    /**
     * @param  array<mixed>  $leaves
     */
    private function replaceLeaves(array $leaves): void
    {
        $rows = $this->rows($leaves, fn (array $r, int $id): array => [
            'id' => $id,
            'member_id' => filter_var($r['member_id'] ?? null, FILTER_VALIDATE_INT) ?: null,
            'member_name' => $this->text($r['member_name'] ?? '', 120),
            'starts_on' => $this->timestamp($r['starts_on'] ?? null)?->toDateString(),
            'ends_on' => $this->timestamp($r['ends_on'] ?? null)?->toDateString(),
            'reason' => (string) ($r['reason'] ?? ''),
            'proof_url' => $this->text($r['proof_url'] ?? '', 500) ?: null,
            'created_at' => $this->timestamp($r['created_at'] ?? null),
            'updated_at' => $this->timestamp($r['updated_at'] ?? null),
        ]);

        DB::table('leave_requests')->delete();
        foreach (array_chunk($rows, 200) as $chunk) {
            DB::table('leave_requests')->insert($chunk);
        }
    }

    /**
     * Normalise rows, keeping their ids so links between records survive. Duplicate ids are dropped.
     *
     * @param  array<mixed>  $items
     * @param  callable(array<string, mixed>, int): array<string, mixed>  $map
     * @return list<array<string, mixed>>
     */
    private function rows(array $items, callable $map): array
    {
        $rows = [];
        foreach (array_values($items) as $index => $item) {
            $item = is_array($item) ? $item : [];
            $id = filter_var($item['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: $index + 1;
            if (isset($rows[$id])) {
                $id = max(array_keys($rows)) + 1;
            }
            $rows[$id] = $map($item, $id);
        }

        return array_values($rows);
    }

    private function text(mixed $value, int $max): string
    {
        return mb_substr(trim(is_scalar($value) ? (string) $value : ''), 0, $max);
    }

    /**
     * Accepts ISO dates and JavaScript's Date#toString() ("Sat Nov 28 2026 04:18:34 GMT+0000 (Coordinated Universal Time)").
     */
    private function timestamp(mixed $value, bool $now = true): ?CarbonImmutable
    {
        $raw = trim((string) preg_replace('/\s*\([^)]*\)\s*$/', '', is_scalar($value) ? (string) $value : ''));
        if ($raw !== '') {
            try {
                return CarbonImmutable::parse($raw)->utc();
            } catch (\Throwable) {
                // Falls through to the default below.
            }
        }

        return $now ? CarbonImmutable::now() : null;
    }

    /**
     * Copy every Vercel Blob picture into local storage and point the data at the copies.
     *
     * @param  array<string, mixed>  $data
     * @return array{0: array<string, mixed>, 1: array{copied: int, failed: list<string>}}
     */
    private function importMedia(array $data): array
    {
        $json = (string) json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        preg_match_all(self::IMPORTABLE_MEDIA, $json, $matches);

        $replacements = [];
        $failed = [];
        foreach (array_unique($matches[0]) as $url) {
            $local = $this->media->storeRemote($url);
            if ($local === null) {
                $failed[] = $url;
            } else {
                $replacements[$url] = $local;
            }
        }

        /** @var array<string, mixed> $rewritten */
        $rewritten = json_decode(strtr($json, $replacements), true);

        return [$rewritten, ['copied' => count($replacements), 'failed' => $failed]];
    }

    /**
     * @param  array<string, mixed>  $incoming
     * @param  list<string>  $sections
     * @return array<string, mixed>
     */
    private function useDefaultText(array $incoming, array $sections): array
    {
        if ($sections === []) {
            return $incoming;
        }

        /** @var array<string, mixed> $defaults */
        $defaults = config('faction.default_content', []);
        foreach ($sections as $section) {
            if (! is_array($defaults[$section] ?? null)) {
                continue;
            }
            $incoming[$section] = $this->overlayImages($defaults[$section], is_array($incoming[$section] ?? null) ? $incoming[$section] : []);
        }

        return $incoming;
    }

    /**
     * @param  array<string, mixed>  $text
     * @param  array<string, mixed>  $source
     * @return array<string, mixed>
     */
    private function overlayImages(array $text, array $source): array
    {
        foreach ($text as $key => $value) {
            if (is_array($value) && is_array($source[$key] ?? null) && ! array_is_list($value)) {
                $text[$key] = $this->overlayImages($value, $source[$key]);
            } elseif (preg_match(self::IMAGE_KEY, (string) $key) && is_string($source[$key] ?? null) && $source[$key] !== '') {
                $text[$key] = $source[$key];
            }
        }

        return $text;
    }
}
