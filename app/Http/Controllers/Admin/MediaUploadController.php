<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UploadMediaRequest;
use App\Services\MediaStorageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MediaUploadController extends Controller
{
    public function __construct(
        private readonly MediaStorageService $media,
    ) {}

    public function store(UploadMediaRequest $request): JsonResponse
    {
        $file = $request->file('image');
        if ($file === null) {
            return response()->json(['error' => 'File gambar tidak ditemukan.'], 422);
        }

        $previousUrl = $request->string('previous_url')->toString();
        $url = $this->media->store($file, $previousUrl !== '' && $request->user()?->can('admin') ? $previousUrl : null);

        return response()->json([
            'url' => $url,
            'storage' => 'public-storage',
        ]);
    }

    public function destroy(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'url' => ['required', 'string', 'max:500'],
        ], [
            'url.required' => 'URL gambar wajib diisi.',
        ]);

        $deleted = $this->media->deleteManagedImage((string) $validated['url']);

        return response()->json(['deleted' => $deleted]);
    }
}
