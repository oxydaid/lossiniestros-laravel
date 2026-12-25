<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreLeaveRequest;
use App\Models\LeaveRequest;
use App\Models\Member;
use App\Services\LeaveNotifier;
use App\Services\MediaStorageService;
use App\Services\SeoMetaBuilder;
use App\Services\SiteContentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Members tell High Command they will miss an important gang activity.
 */
class LeaveController extends Controller
{
    public function create(Request $request, SiteContentService $siteContent, SeoMetaBuilder $seoBuilder, LeaveNotifier $notifier): Response
    {
        $seo = $seoBuilder->forAdmin($siteContent->getContent(), 'Form Perizinan');

        return Inertia::render('Leave', [
            'member' => $this->ownMember($request)->only(['id', 'ic_name']),
            'configured' => $notifier->isConfigured(),
            'seo' => $seo,
        ])->withViewData(['seo' => $seo]);
    }

    public function store(StoreLeaveRequest $request, LeaveNotifier $notifier, MediaStorageService $media): RedirectResponse
    {
        $member = $this->ownMember($request);
        $data = $request->validated();
        $leave = ['starts_on' => (string) $data['starts_on'], 'ends_on' => (string) $data['ends_on'], 'reason' => (string) $data['reason']];
        $proof = $request->file('proof');
        $sent = $notifier->send($member, $leave, $proof);

        if (! $sent) {
            return back()->withErrors(['reason' => 'Izin belum terkirim: Discord/WhatsApp belum diatur atau sedang gangguan. Coba lagi sebentar lagi atau hubungi High Command.']);
        }

        // Kept only once Discord or WhatsApp has it, so a failed try can be sent again without a duplicate.
        LeaveRequest::query()->create([
            ...$leave,
            'member_id' => $member->id,
            'member_name' => $member->ic_name,
            'proof_url' => $proof === null ? null : $media->store($proof),
        ]);

        return redirect()->route('leave.create')->with('toast', ['type' => 'success', 'message' => 'Izin terkirim ke High Command.']);
    }

    private function ownMember(Request $request): Member
    {
        return Member::query()->findOrFail($request->user()?->member_id);
    }
}
