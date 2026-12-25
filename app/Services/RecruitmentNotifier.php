<?php

namespace App\Services;

use App\Models\RecruitmentApplication;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class RecruitmentNotifier
{
    public function __construct(
        private readonly SiteContentService $siteContent,
        private readonly WhatsAppNotifier $whatsApp,
    ) {}

    /**
     * Post the application to the members' WhatsApp group and the faction's Discord channel, retrying while Discord is down.
     */
    public function notify(RecruitmentApplication $application): void
    {
        $this->whatsApp->toGroup(implode("\n", [
            "*Pendaftaran Baru (#{$application->id})*",
            "Nama IC: {$application->ic_name}",
            "Discord: {$application->discord_tag}",
            'Alasan: '.Str::limit($application->reason, 500),
            '',
            'Detail (khusus officer, perlu login): '.route('admin.recruitment.index'),
        ]));

        $content = $this->siteContent->getContent();
        $webhookUrl = trim((string) data_get($content, 'joinModal.discordWebhookUrl'));
        if ($webhookUrl === '') {
            return;
        }

        $gold = ltrim((string) data_get($content, 'theme.gold', '#DA4E4E'), '#');

        try {
            Http::timeout(5)
                ->retry(3, 1000, fn (\Throwable $e): bool => $e instanceof ConnectionException
                    || ($e instanceof RequestException && ($e->response->status() === 429 || $e->response->serverError())))
                ->post($webhookUrl, [
                    'username' => Str::limit(data_get($content, 'brand.name', 'Faction').' Recruitment', 80, ''),
                    'embeds' => [[
                        'title' => "Pendaftaran Baru (#{$application->id})",
                        'color' => ctype_xdigit($gold) && strlen($gold) === 6 ? hexdec($gold) : 0xDA4E4E,
                        'fields' => [
                            ['name' => 'Nama IC', 'value' => $application->ic_name, 'inline' => true],
                            ['name' => 'Discord', 'value' => $application->discord_tag, 'inline' => true],
                            ['name' => 'WhatsApp', 'value' => $application->whatsapp ? "https://wa.me/{$application->whatsapp}" : '-', 'inline' => true],
                            ['name' => 'Umur OOC', 'value' => $application->ooc_age ? "{$application->ooc_age} th" : '-', 'inline' => true],
                            ['name' => 'Jam Aktif', 'value' => $application->active_hours ?: '-'],
                            ['name' => 'Pengalaman RP', 'value' => Str::limit($application->rp_experience ?: '-', 1000)],
                            ['name' => 'Alasan Bergabung', 'value' => Str::limit($application->reason, 1000)],
                        ],
                        'url' => route('admin.recruitment.index'),
                        'timestamp' => $application->created_at?->toIso8601String(),
                    ]],
                    'allowed_mentions' => ['parse' => []],
                ]);
        } catch (\Throwable $e) {
            // The application is already saved; a failed notification must not lose it.
            Log::warning('Recruitment webhook failed', ['application' => $application->id, 'error' => $e->getMessage()]);
        }
    }
}
