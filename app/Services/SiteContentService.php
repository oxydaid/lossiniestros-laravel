<?php

namespace App\Services;

use App\Models\Member;
use App\Models\SiteSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class SiteContentService
{
    public const CACHE_CONTENT = 'faction.site_content.main';

    public const CACHE_HIGH_COMMAND = 'faction.members.high_command';

    public function __construct(
        private readonly MediaStorageService $media,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function getContent(): array
    {
        /** @var array<string, mixed> $defaults */
        $defaults = config('faction.default_content', []);

        /** @var array<string, mixed> $stored */
        $stored = Cache::memo()->rememberForever(self::CACHE_CONTENT, function (): array {
            $setting = SiteSetting::query()->find('main');

            return is_array($setting?->data) ? $setting->data : [];
        });

        return $this->deepMergeContent($defaults, $stored);
    }

    /**
     * Content safe for visitors: webhooks and WhatsApp credentials stay on the server.
     *
     * @return array<string, mixed>
     */
    public function getPublicContent(): array
    {
        return self::withoutSecrets($this->getContent());
    }

    /**
     * @param  array<string, mixed>  $content
     * @return array<string, mixed>
     */
    public static function withoutSecrets(array $content): array
    {
        unset($content['joinModal']['discordWebhookUrl'], $content['leave'], $content['whatsapp']);

        return $content;
    }

    /**
     * Shared layout slice for every Inertia page to avoid shipping heavy copy on /members or /admin.
     *
     * @return array{theme: mixed, brand: mixed, joinModal: mixed, footer: mixed, seo: mixed}
     */
    public function getLayoutProps(): array
    {
        $content = $this->getPublicContent();

        return [
            'theme' => $content['theme'],
            'brand' => $content['brand'],
            'joinModal' => $content['joinModal'],
            'footer' => $content['footer'],
            'seo' => $content['seo'],
        ];
    }

    /**
     * Update site content atomically using a row lock to prevent concurrent lost updates.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function updateContent(array $payload): array
    {
        /** @var array{updated: array<string, mixed>, orphaned: list<string>} $result */
        $result = DB::transaction(function () use ($payload): array {
            /** @var array<string, mixed> $defaults */
            $defaults = config('faction.default_content', []);
            $existing = SiteSetting::query()->where('key', 'main')->lockForUpdate()->first();
            $stored = is_array($existing?->data) ? $existing->data : [];

            $previous = $this->deepMergeContent($defaults, $stored);
            $updated = $this->deepMergeContent($previous, $payload);

            SiteSetting::query()->updateOrCreate(
                ['key' => 'main'],
                ['data' => $updated],
            );

            Cache::memo()->forever(self::CACHE_CONTENT, $updated);

            $prevUrls = $this->media->collectSiteImageUrls($previous);
            $nextUrls = $this->media->collectSiteImageUrls($updated);

            return [
                'updated' => $updated,
                'orphaned' => array_values(array_diff($prevUrls, $nextUrls)),
            ];
        });

        foreach ($result['orphaned'] as $url) {
            $this->media->deleteUnusedImage($url);
        }

        return $result['updated'];
    }

    /**
     * Overwrite the stored content wholesale (used by backup restore). Unknown keys are dropped.
     *
     * @param  array<string, mixed>  $content
     */
    public function replaceContent(array $content): void
    {
        /** @var array<string, mixed> $defaults */
        $defaults = config('faction.default_content', []);
        $merged = $this->deepMergeContent($defaults, $content);

        SiteSetting::query()->updateOrCreate(['key' => 'main'], ['data' => $merged]);
        Cache::memo()->forever(self::CACHE_CONTENT, $merged);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getHighCommand(int $limit = 4): array
    {
        /** @var list<array<string, mixed>> $items */
        $items = Cache::memo()->rememberForever(self::CACHE_HIGH_COMMAND, function () use ($limit): array {
            return Member::query()
                ->highCommand()
                ->limit($limit)
                ->get([
                    'id',
                    'ic_name',
                    'avatar_url',
                    'division',
                    'rank',
                    'bio',
                    'is_high_command',
                    'display_order',
                    'status',
                ])
                ->toArray();
        });

        return array_slice($items, 0, $limit);
    }

    public function forgetHighCommandCache(): void
    {
        Cache::memo()->forget(self::CACHE_HIGH_COMMAND);
    }

    /**
     * Merge nested associative sections while replacing list arrays (stats, paragraphs, requirements) atomically.
     *
     * @param  array<string, mixed>  $base
     * @param  array<string, mixed>  $incoming
     * @return array<string, mixed>
     */
    private function deepMergeContent(array $base, array $incoming): array
    {
        $result = $base;

        foreach ($incoming as $key => $value) {
            if (! array_key_exists($key, $base)) {
                continue;
            }

            if (is_array($value) && is_array($base[$key]) && ! array_is_list($base[$key]) && ! array_is_list($value)) {
                /** @var array<string, mixed> $baseSub */
                $baseSub = $base[$key];
                /** @var array<string, mixed> $incomingSub */
                $incomingSub = $value;
                $result[$key] = $this->deepMergeContent($baseSub, $incomingSub);
            } else {
                $result[$key] = $value;
            }
        }

        return $result;
    }
}
