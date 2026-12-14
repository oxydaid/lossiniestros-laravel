<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\BackupService;
use App\Services\SeoMetaBuilder;
use App\Services\SiteContentService;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BackupController extends Controller
{
    public function __construct(
        private readonly BackupService $backups,
        private readonly SiteContentService $siteContent,
        private readonly SeoMetaBuilder $seo,
    ) {}

    public function index(): Response
    {
        $seo = $this->seo->forAdmin($this->siteContent->getContent(), 'Backup & Restore');

        return Inertia::render('Admin/Backup', ['seo' => $seo])->withViewData(['seo' => $seo]);
    }

    public function download(): StreamedResponse
    {
        $json = (string) json_encode($this->backups->export(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        return response()->streamDownload(fn () => print ($json), 'faction-backup-'.now()->format('Y-m-d').'.json', [
            'Content-Type' => 'application/json',
        ]);
    }

    public function restore(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'file' => ['required', 'file', 'max:20480'],
            'mode' => ['required', Rule::in(BackupService::MODES)],
            'import_media' => ['boolean'],
        ], [
            'file.required' => 'Pilih file backup JSON.',
            'file.max' => 'File backup maksimal 20MB.',
        ]);

        $backup = json_decode((string) $request->file('file')?->get(), true);
        if (! is_array($backup)) {
            return back()->withErrors(['file' => 'File bukan JSON yang valid.']);
        }

        if ($data['import_media'] ?? false) {
            // Copying pictures can outlast the usual 30 s limit of shared hosting.
            @set_time_limit(300);
        }

        try {
            $result = $this->backups->restore($backup, $data['mode'], (bool) ($data['import_media'] ?? false));
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['file' => $e->getMessage()]);
        } catch (QueryException $e) {
            Log::error('Backup restore failed', ['error' => $e->getMessage()]);

            return back()->withErrors(['file' => 'Data backup bentrok dengan aturan database (misalnya nama divisi/rank kembar). Tidak ada data yang diubah.']);
        }

        $message = $result['mode'] === 'full'
            ? sprintf('Restore selesai: %d anggota, %d divisi, %d rank, %d foto, %d cerita, %d pelamar.', $result['counts']['members'], $result['counts']['divisions'], $result['counts']['ranks'], $result['counts']['gallery'], $result['counts']['stories'], $result['counts']['applications'])
            : 'Konten situs dipulihkan.';
        if ($result['media']['copied'] > 0 || $result['media']['failed'] !== []) {
            $message .= sprintf(' %d gambar disalin, %d gagal.', $result['media']['copied'], count($result['media']['failed']));
        }

        return back()->with('toast', ['type' => $result['media']['failed'] === [] ? 'success' : 'error', 'message' => $message]);
    }
}
