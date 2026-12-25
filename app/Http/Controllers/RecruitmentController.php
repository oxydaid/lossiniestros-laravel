<?php

namespace App\Http\Controllers;

use App\Http\Requests\SubmitApplicationRequest;
use App\Models\RecruitmentApplication;
use App\Services\RecruitmentNotifier;
use App\Services\SeoMetaBuilder;
use App\Services\SiteContentService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

use function Illuminate\Support\defer;

class RecruitmentController extends Controller
{
    public function store(SubmitApplicationRequest $request, RecruitmentNotifier $notifier): RedirectResponse
    {
        $application = RecruitmentApplication::query()->create($request->applicationAttributes());

        // Sent after the response, so the applicant never waits on Discord.
        defer(fn () => $notifier->notify($application));

        return back()->with('toast', [
            'type' => 'success',
            'message' => 'Lamaran terkirim! Gabung Discord dan grup WhatsApp agar High Command bisa menghubungi Anda.',
        ]);
    }

    /**
     * The applicant's own status page; reachable only through the signed link sent on WhatsApp.
     */
    public function show(RecruitmentApplication $application, SiteContentService $siteContent, SeoMetaBuilder $seoBuilder): Response
    {
        $seo = $seoBuilder->forAdmin($siteContent->getContent(), 'Status Pendaftaran');

        return Inertia::render('Recruitment/Status', [
            'application' => $application->only(['ic_name', 'status', 'created_at', 'updated_at']),
            'seo' => $seo,
        ])->withViewData(['seo' => $seo]);
    }
}
