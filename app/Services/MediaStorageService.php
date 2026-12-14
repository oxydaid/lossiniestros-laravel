<?php

namespace App\Services;

use App\Models\GalleryItem;
use App\Models\Member;
use App\Models\SiteSetting;
use App\Models\Story;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MediaStorageService
{
    public const THUMB_WIDTH = 640;

    private const REMOTE_MAX_BYTES = 8 * 1024 * 1024;

    /** @var array<string, string> */
    private const IMAGE_EXTENSIONS = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/avif' => 'avif',
        'image/gif' => 'gif',
    ];

    public function store(UploadedFile $file, ?string $previousUrl = null): string
    {
        $ext = strtolower($file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'webp');
        $url = $this->storeContents((string) $file->get(), $ext, $file->getClientOriginalName());

        if ($previousUrl !== null && $previousUrl !== '') {
            $this->deleteManagedImage($previousUrl);
        }

        return $url;
    }

    /**
     * Copy a remote image into local storage. Returns null when it is not a reachable image.
     */
    public function storeRemote(string $url): ?string
    {
        try {
            $response = Http::timeout(30)->retry(2, 500, throw: false)->get($url);
        } catch (\Throwable $e) {
            Log::warning('Remote image download failed', ['url' => $url, 'error' => $e->getMessage()]);

            return null;
        }

        $mime = strtolower(trim(explode(';', (string) $response->header('Content-Type'))[0]));
        $body = $response->body();
        if (! $response->successful() || ! isset(self::IMAGE_EXTENSIONS[$mime]) || strlen($body) > self::REMOTE_MAX_BYTES) {
            return null;
        }

        return $this->storeContents($body, self::IMAGE_EXTENSIONS[$mime], (string) parse_url($url, PHP_URL_PATH));
    }

    public function deleteManagedImage(?string $url): bool
    {
        $relativePath = $this->extractManagedPath($url);
        if ($relativePath === null) {
            return false;
        }

        $disk = $this->disk();
        $disk->delete($this->thumbnailPath($relativePath));
        if (! $disk->exists($relativePath)) {
            return false;
        }

        return $disk->delete($relativePath);
    }

    /**
     * Delete a managed image only when no record points at it any more.
     * Call after the change is saved.
     */
    public function deleteUnusedImage(?string $url): void
    {
        $path = $this->extractManagedPath($url);
        if ($path !== null && ! $this->isReferenced(basename($path))) {
            $this->deleteManagedImage($url);
        }
    }

    /**
     * Whether any record still refers to this upload. The file name is unique and has
     * no slashes, so a LIKE match also finds it inside JSON columns.
     */
    public function isReferenced(string $filename): bool
    {
        $like = '%'.$filename.'%';

        return GalleryItem::query()->where('image_url', 'like', $like)->exists()
            || Story::query()->where('panels', 'like', $like)->orWhere('narrative', 'like', $like)->exists()
            || Member::query()->where('avatar_url', 'like', $like)->orWhere('bio', 'like', $like)->exists()
            || SiteSetting::query()->where('data', 'like', $like)->exists();
    }

    /**
     * Build the small preview the public pages show in grids. Skips formats GD cannot read.
     */
    public function makeThumbnail(string $relativePath): bool
    {
        $disk = $this->disk();
        $source = @imagecreatefromstring((string) $disk->get($relativePath));
        if ($source === false) {
            return false;
        }

        $width = imagesx($source);
        $thumb = $width > self::THUMB_WIDTH ? imagescale($source, self::THUMB_WIDTH) : $source;
        if ($thumb === false) {
            return false;
        }

        ob_start();
        imagewebp($thumb, null, 75);
        $disk->put($this->thumbnailPath($relativePath), (string) ob_get_clean());

        return true;
    }

    public function thumbnailPath(string $relativePath): string
    {
        return dirname($relativePath).'/thumbs/'.pathinfo($relativePath, PATHINFO_FILENAME).'.webp';
    }

    /**
     * Collect all image URLs referenced inside SiteContent so orphaned files can be cleaned up.
     *
     * @param  array<string, mixed>  $content
     * @return list<string>
     */
    public function collectSiteImageUrls(array $content): array
    {
        $candidates = [
            data_get($content, 'brand.logoUrl'),
            data_get($content, 'hero.bgImageUrl'),
            data_get($content, 'hero.characterImageUrl'),
            data_get($content, 'story.chapter1.imageUrl'),
            data_get($content, 'story.chapter2.imageUrl'),
            data_get($content, 'territory.bgImageUrl'),
            data_get($content, 'seo.ogImageUrl'),
        ];

        $urls = [];
        foreach ($candidates as $url) {
            if (is_string($url) && trim($url) !== '') {
                $urls[] = trim($url);
            }
        }

        return array_values(array_unique($urls));
    }

    public function disk(): Filesystem
    {
        return Storage::disk((string) config('media.disk', 'public'));
    }

    private function storeContents(string $contents, string $ext, string $originalName): string
    {
        $directory = trim((string) config('media.directory', 'uploads'), '/');
        $prefix = rtrim((string) config('media.url_prefix', '/storage/uploads'), '/');

        $safeBase = Str::limit(Str::slug(pathinfo($originalName, PATHINFO_FILENAME)) ?: 'image', 40, '');
        $filename = sprintf('%d-%s-%s.%s', now()->getTimestampMs(), Str::random(8), $safeBase, $ext);

        $this->disk()->put("{$directory}/{$filename}", $contents);
        $this->makeThumbnail("{$directory}/{$filename}");

        return "{$prefix}/{$filename}";
    }

    private function extractManagedPath(?string $url): ?string
    {
        if ($url === null || trim($url) === '') {
            return null;
        }

        $trimmed = trim($url);
        $prefix = rtrim((string) config('media.url_prefix', '/storage/uploads'), '/').'/';
        $directory = trim((string) config('media.directory', 'uploads'), '/');

        $filename = null;
        if (str_starts_with($trimmed, $prefix)) {
            $filename = substr($trimmed, strlen($prefix));
        } else {
            $parsedPath = parse_url($trimmed, PHP_URL_PATH);
            if (is_string($parsedPath) && str_starts_with($parsedPath, $prefix)) {
                $filename = substr($parsedPath, strlen($prefix));
            }
        }

        if ($filename === null || $filename === '' || str_contains($filename, '..') || str_contains($filename, '/') || str_contains($filename, '\\')) {
            return null;
        }

        return "{$directory}/{$filename}";
    }
}
