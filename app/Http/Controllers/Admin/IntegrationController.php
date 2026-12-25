<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\SeoMetaBuilder;
use App\Services\SiteContentService;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Discord webhooks and the GoWA WhatsApp account. Saved through ContentController::update.
 */
class IntegrationController extends Controller
{
    public function __invoke(SiteContentService $siteContent, SeoMetaBuilder $seoBuilder): Response
    {
        $content = $siteContent->getContent();
        $seo = $seoBuilder->forAdmin($content, 'Integrasi');
        $whatsapp = $content['whatsapp'];

        return Inertia::render('Admin/Integrations', [
            'integrations' => [
                'joinModal' => ['discordWebhookUrl' => $content['joinModal']['discordWebhookUrl']],
                'leave' => ['discordWebhookUrl' => $content['leave']['discordWebhookUrl']],
                'whatsapp' => [...$whatsapp, 'password' => ''],
            ],
            'hasWhatsappPassword' => $whatsapp['password'] !== '',
            'seo' => $seo,
        ])->withViewData(['seo' => $seo]);
    }
}
