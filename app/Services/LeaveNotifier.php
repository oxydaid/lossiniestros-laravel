<?php

namespace App\Services;

use App\Models\Member;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Posts a member's leave notice to its own Discord channel and to the members' WhatsApp group.
 */
class LeaveNotifier
{
    public function __construct(
        private readonly SiteContentService $siteContent,
        private readonly WhatsAppNotifier $whatsApp,
    ) {}

    public function isConfigured(): bool
    {
        return $this->webhookUrl() !== '' || $this->whatsApp->hasGroup();
    }

    /**
     * Sent while the member waits, so a failure can be shown instead of lost. True once either channel has it.
     *
     * @param  array{starts_on: string, ends_on: string, reason: string}  $leave
     */
    public function send(Member $member, array $leave, ?UploadedFile $proof): bool
    {
        $sentToWhatsApp = $this->whatsApp->toGroup(implode("\n", [
            '*Form Perizinan*',
            "Nama: {$member->ic_name}",
            'Waktu: '.$this->period($leave['starts_on'], $leave['ends_on']),
            'Alasan: '.Str::limit($leave['reason'], 1000),
            '',
            'Riwayat izin (khusus officer, perlu login): '.route('admin.leaves.index'),
        ]));

        return $this->sendToDiscord($member, $leave, $proof) || $sentToWhatsApp;
    }

    /**
     * @param  array{starts_on: string, ends_on: string, reason: string}  $leave
     */
    private function sendToDiscord(Member $member, array $leave, ?UploadedFile $proof): bool
    {
        $webhookUrl = $this->webhookUrl();
        if ($webhookUrl === '') {
            return false;
        }

        $content = $this->siteContent->getContent();
        $gold = ltrim((string) data_get($content, 'theme.gold', '#DA4E4E'), '#');
        $embed = [
            'title' => 'Form Perizinan',
            'color' => ctype_xdigit($gold) && strlen($gold) === 6 ? hexdec($gold) : 0xDA4E4E,
            'fields' => [
                ['name' => 'Nama', 'value' => $member->ic_name],
                ['name' => 'Waktu', 'value' => $this->period($leave['starts_on'], $leave['ends_on'])],
                ['name' => 'Alasan', 'value' => Str::limit($leave['reason'], 1000)],
            ],
            'timestamp' => now()->toIso8601String(),
        ];
        $request = Http::timeout(5)->retry(3, 1000, fn (\Throwable $e): bool => $e instanceof ConnectionException
            || ($e instanceof RequestException && ($e->response->status() === 429 || $e->response->serverError())));
        $payload = [
            'username' => Str::limit(data_get($content, 'brand.name', 'Faction').' Perizinan', 80, ''),
            'allowed_mentions' => ['parse' => []],
        ];

        try {
            if ($proof === null) {
                $request->post($webhookUrl, [...$payload, 'embeds' => [$embed]])->throw();
            } else {
                $name = 'bukti.'.($proof->guessExtension() ?: 'jpg');
                $embed['fields'][] = ['name' => 'Dokumentasi Bukti', 'value' => $name];
                $embed['image'] = ['url' => "attachment://{$name}"];
                $request->timeout(20)->attach('files[0]', (string) file_get_contents($proof->getRealPath()), $name)
                    ->post($webhookUrl, ['payload_json' => json_encode([...$payload, 'embeds' => [$embed]])])->throw();
            }
        } catch (\Throwable $e) {
            Log::warning('Leave webhook failed', ['member' => $member->id, 'error' => $e->getMessage()]);

            return false;
        }

        return true;
    }

    private function webhookUrl(): string
    {
        return trim((string) data_get($this->siteContent->getContent(), 'leave.discordWebhookUrl'));
    }

    private function period(string $startsOn, string $endsOn): string
    {
        $format = function (string $date): string {
            $day = Carbon::parse($date);
            $day->locale('id');

            return $day->translatedFormat('l, j F Y');
        };

        return $startsOn === $endsOn ? $format($startsOn) : $format($startsOn).' – '.$format($endsOn);
    }
}
