<?php

namespace App\Http\Controllers;

use App\Http\Requests\SubmitApplicationRequest;
use App\Models\RecruitmentApplication;
use App\Services\RecruitmentNotifier;
use Illuminate\Http\RedirectResponse;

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
}
