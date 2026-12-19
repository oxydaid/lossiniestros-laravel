<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LeaveRequest;
use App\Services\MediaStorageService;
use App\Services\SeoMetaBuilder;
use App\Services\SiteContentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * History of the leave notices members sent, for High Command.
 */
class LeaveController extends Controller
{
    public function index(Request $request, SiteContentService $siteContent, SeoMetaBuilder $seoBuilder): Response
    {
        $q = trim($request->string('q')->toString());
        $upcoming = $request->string('when')->toString() === 'upcoming';
        $like = '%'.addcslashes($q, '%_\\').'%';
        $seo = $seoBuilder->forAdmin($siteContent->getContent(), 'Riwayat Izin');

        return Inertia::render('Admin/Leaves', [
            'leaves' => LeaveRequest::query()
                ->when($upcoming, fn ($query) => $query->where('ends_on', '>=', today()->toDateString()))
                ->when($q !== '', fn ($query) => $query->whereAny(['member_name', 'reason'], 'like', $like))
                ->latest('id')
                ->paginate(20, ['id', 'member_name', 'starts_on', 'ends_on', 'reason', 'proof_url', 'created_at'])
                ->withQueryString(),
            'filters' => ['q' => $q, 'when' => $upcoming ? 'upcoming' : ''],
            'seo' => $seo,
        ])->withViewData(['seo' => $seo]);
    }

    public function destroy(LeaveRequest $leave, MediaStorageService $media): RedirectResponse
    {
        $leave->delete();
        $media->deleteUnusedImage($leave->proof_url);

        return back()->with('toast', ['type' => 'success', 'message' => "Izin {$leave->member_name} dihapus."]);
    }
}
