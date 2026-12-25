<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Sends text messages through the faction's GoWA server (WhatsApp REST API).
 */
class WhatsAppNotifier
{
    public function __construct(
        private readonly SiteContentService $siteContent,
    ) {}

    /**
     * Post to the community's announcement group; the bot must be a community admin.
     */
    public function toCommunity(string $message): bool
    {
        return $this->send($this->setting('communityId'), $message);
    }

    /**
     * Post to the members' group, tagging everyone.
     */
    public function toGroup(string $message): bool
    {
        return $this->send($this->setting('groupId'), $message, ['@everyone']);
    }

    public function toNumber(string $phone, string $message): bool
    {
        return $this->send(preg_replace('/\D/', '', $phone) ?? '', $message);
    }

    public function hasGroup(): bool
    {
        return $this->isConfigured() && $this->setting('groupId') !== '';
    }

    private function isConfigured(): bool
    {
        return $this->setting('baseUrl') !== '' && $this->setting('username') !== '' && $this->setting('password') !== '';
    }

    /**
     * @param  list<string>  $mentions
     */
    private function send(string $recipient, string $message, array $mentions = []): bool
    {
        if ($recipient === '' || ! $this->isConfigured()) {
            return false;
        }

        $deviceId = $this->setting('deviceId');

        try {
            Http::baseUrl(rtrim($this->setting('baseUrl'), '/'))
                ->withBasicAuth($this->setting('username'), $this->setting('password'))
                ->withHeaders($deviceId === '' ? [] : ['X-Device-Id' => rawurlencode($deviceId)])
                ->timeout(10)
                ->retry(2, 1000, fn (\Throwable $e): bool => $e instanceof ConnectionException
                    || ($e instanceof RequestException && ($e->response->status() === 429 || $e->response->serverError())))
                ->post('/send/message', array_filter([
                    'phone' => $recipient,
                    'message' => $message,
                    'mentions' => $mentions,
                ]))
                ->throw();
        } catch (\Throwable $e) {
            Log::warning('WhatsApp send failed', ['recipient' => $recipient, 'error' => $e->getMessage()]);

            return false;
        }

        return true;
    }

    private function setting(string $key): string
    {
        return trim((string) data_get($this->siteContent->getContent(), "whatsapp.{$key}"));
    }
}
