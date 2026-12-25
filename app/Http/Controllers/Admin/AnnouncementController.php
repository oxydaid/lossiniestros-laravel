<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Services\SeoMetaBuilder;
use App\Services\SiteContentService;
use App\Services\WhatsAppNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

use function Illuminate\Support\defer;

class AnnouncementController extends Controller
{
    public function index(SiteContentService $siteContent, SeoMetaBuilder $seoBuilder): Response
    {
        $seo = $seoBuilder->forAdmin($siteContent->getContent(), 'Pengumuman');

        return Inertia::render('Admin/Announcements', [
            'announcements' => Announcement::query()->latest('id')->paginate(20, ['id', 'title', 'body', 'author_name', 'created_at']),
            'seo' => $seo,
        ])->withViewData(['seo' => $seo]);
    }

    public function store(Request $request, WhatsAppNotifier $whatsApp): RedirectResponse
    {
        $announcement = Announcement::query()->create([
            ...$this->validated($request),
            'author_name' => $request->user()->name,
        ]);

        // Sent after the response, so a slow WhatsApp server never holds up the officer.
        defer(fn () => $whatsApp->toCommunity("*{$announcement->title}*\n\n{$announcement->body}\n\n".route('announcements.index')));

        return back()->with('toast', ['type' => 'success', 'message' => 'Pengumuman diterbitkan.']);
    }

    public function update(Request $request, Announcement $announcement): RedirectResponse
    {
        $announcement->update($this->validated($request));

        return back()->with('toast', ['type' => 'success', 'message' => 'Pengumuman diperbarui.']);
    }

    public function destroy(Announcement $announcement): RedirectResponse
    {
        $announcement->delete();

        return back()->with('toast', ['type' => 'success', 'message' => 'Pengumuman dihapus.']);
    }

    /**
     * @return array{title: string, body: string}
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'body' => ['required', 'string', 'max:4000'],
        ]);
    }
}
