<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RecruitmentApplication;
use App\Services\SeoMetaBuilder;
use App\Services\SiteContentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class RecruitmentController extends Controller
{
    public function __construct(
        private readonly SiteContentService $siteContent,
        private readonly SeoMetaBuilder $seo,
    ) {}

    public function index(Request $request): Response
    {
        $status = $request->string('status')->toString();
        $status = in_array($status, RecruitmentApplication::STATUSES, true) ? $status : '';
        $seo = $this->seo->forAdmin($this->siteContent->getContent(), 'Pelamar Rekrutmen');

        return Inertia::render('Admin/Recruitment', [
            'applications' => RecruitmentApplication::query()
                ->when($status !== '', fn ($query) => $query->where('status', $status))
                ->latest('id')
                ->paginate(20)
                ->withQueryString(),
            'counts' => RecruitmentApplication::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
            'status' => $status,
            'seo' => $seo,
        ])->withViewData(['seo' => $seo]);
    }

    public function update(Request $request, RecruitmentApplication $application): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(RecruitmentApplication::STATUSES)],
            'admin_notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'status.in' => 'Status lamaran tidak valid.',
        ]);

        $application->update([
            'status' => $data['status'],
            'admin_notes' => (string) ($data['admin_notes'] ?? ''),
        ]);

        return back()->with('toast', ['type' => 'success', 'message' => "Lamaran {$application->ic_name} diperbarui."]);
    }

    public function destroy(RecruitmentApplication $application): RedirectResponse
    {
        $application->delete();

        return back()->with('toast', ['type' => 'success', 'message' => "Lamaran {$application->ic_name} dihapus."]);
    }
}
