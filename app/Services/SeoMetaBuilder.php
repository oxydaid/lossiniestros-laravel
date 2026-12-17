<?php

namespace App\Services;

class SeoMetaBuilder
{
    /**
     * @param  array<string, mixed>  $content
     * @return array<string, mixed>
     */
    public function forHome(array $content): array
    {
        /** @var array<string, mixed> $brand */
        $brand = $content['brand'] ?? [];
        /** @var array<string, mixed> $hero */
        $hero = $content['hero'] ?? [];
        /** @var array<string, mixed> $seo */
        $seo = $content['seo'] ?? [];
        /** @var array<string, mixed> $joinModal */
        $joinModal = $content['joinModal'] ?? [];

        $baseUrl = $this->resolveBaseUrl((string) ($seo['canonicalBaseUrl'] ?? ''));
        $canonical = "{$baseUrl}/";
        $title = (string) ($seo['siteTitle'] ?: "{$brand['name']} — {$brand['shortName']} | Vice Side");
        $description = (string) ($seo['metaDescription'] ?: ($hero['subtitle'] ?? ''));
        $ogTitle = (string) ($seo['ogTitle'] ?: "{$brand['name']} — {$brand['tagline']}");
        $ogDescription = (string) ($seo['ogDescription'] ?: $description);
        $ogImage = $this->resolveAbsoluteUrl((string) ($seo['ogImageUrl'] ?: ($hero['bgImageUrl'] ?? '')), $baseUrl);

        $discordUrl = trim((string) ($joinModal['discordUrl'] ?? ''));

        return [
            'title' => $title,
            'description' => $description,
            'keywords' => (string) ($seo['keywords'] ?? ''),
            'robots' => ($seo['robotsIndex'] ?? true) ? 'index, follow' : 'noindex, nofollow',
            'canonical' => $canonical,
            'ogTitle' => $ogTitle,
            'ogDescription' => $ogDescription,
            'ogSiteName' => (string) ($seo['ogSiteName'] ?: ($brand['name'] ?? "The Brandall's 94th")),
            'ogUrl' => $canonical,
            'ogImage' => $ogImage,
            'ogType' => 'website',
            'twitterCard' => (string) ($seo['twitterCard'] ?? 'summary_large_image'),
            'jsonLd' => [
                '@context' => 'https://schema.org',
                '@type' => 'Organization',
                'name' => $brand['name'] ?? "THE BRANDALL'S 94TH",
                'alternateName' => $brand['shortName'] ?? 'TB94',
                'url' => $canonical,
                'description' => $description,
                'sameAs' => $discordUrl !== '' ? [$discordUrl] : [],
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $content
     * @return array<string, mixed>
     */
    public function forMembers(array $content): array
    {
        /** @var array<string, mixed> $brand */
        $brand = $content['brand'] ?? [];
        /** @var array<string, mixed> $hero */
        $hero = $content['hero'] ?? [];
        /** @var array<string, mixed> $seo */
        $seo = $content['seo'] ?? [];

        $baseUrl = $this->resolveBaseUrl((string) ($seo['canonicalBaseUrl'] ?? ''));
        $canonical = "{$baseUrl}/members";
        $brandName = (string) ($brand['name'] ?? "THE BRANDALL'S 94TH");

        return [
            'title' => "Daftar Anggota — {$brandName}",
            'description' => "Daftar lengkap anggota, divisi, jabatan, dan biografi karakter In-Game {$brandName} di Vice Side Roleplay.",
            'keywords' => (string) ($seo['keywords'] ?? ''),
            'robots' => ($seo['robotsIndex'] ?? true) ? 'index, follow' : 'noindex, nofollow',
            'canonical' => $canonical,
            'ogTitle' => "Members Roster — {$brandName}",
            'ogDescription' => "Telusuri seluruh struktur dan anggota {$brandName}.",
            'ogSiteName' => (string) ($seo['ogSiteName'] ?: $brandName),
            'ogUrl' => $canonical,
            'ogImage' => $this->resolveAbsoluteUrl((string) ($seo['ogImageUrl'] ?: ($hero['bgImageUrl'] ?? '')), $baseUrl),
            'ogType' => 'website',
            'twitterCard' => (string) ($seo['twitterCard'] ?? 'summary_large_image'),
            'jsonLd' => null,
        ];
    }

    /**
     * A public sub page. Without its own image it uses the site's Open Graph image.
     *
     * @param  array<string, mixed>  $content
     * @return array<string, mixed>
     */
    public function forPage(array $content, string $path, string $title, string $description, string $image = ''): array
    {
        /** @var array<string, mixed> $seo */
        $seo = $content['seo'] ?? [];
        $baseUrl = $this->resolveBaseUrl((string) ($seo['canonicalBaseUrl'] ?? ''));
        $canonical = $baseUrl.$path;
        $image = $image ?: (string) ($seo['ogImageUrl'] ?: data_get($content, 'hero.bgImageUrl', ''));

        return [
            'title' => $title,
            'description' => $description,
            'keywords' => (string) ($seo['keywords'] ?? ''),
            'robots' => ($seo['robotsIndex'] ?? true) ? 'index, follow' : 'noindex, nofollow',
            'canonical' => $canonical,
            'ogTitle' => $title,
            'ogDescription' => $description,
            'ogSiteName' => (string) ($seo['ogSiteName'] ?: data_get($content, 'brand.name')),
            'ogUrl' => $canonical,
            'ogImage' => $this->resolveAbsoluteUrl($image, $baseUrl),
            'ogType' => 'website',
            'twitterCard' => (string) ($seo['twitterCard'] ?? 'summary_large_image'),
            'jsonLd' => null,
        ];
    }

    /**
     * @param  array<string, mixed>  $content
     * @return array<string, mixed>
     */
    public function forAdmin(array $content, string $title = 'Admin Dashboard'): array
    {
        /** @var array<string, mixed> $brand */
        $brand = $content['brand'] ?? [];
        /** @var array<string, mixed> $seo */
        $seo = $content['seo'] ?? [];
        $baseUrl = $this->resolveBaseUrl((string) ($seo['canonicalBaseUrl'] ?? ''));
        $brandName = (string) ($brand['name'] ?? "The Brandall's 94th");

        return [
            'title' => "{$title} — {$brandName}",
            'description' => "Panel administrasi {$brandName}.",
            'keywords' => '',
            'robots' => 'noindex, nofollow',
            'canonical' => '',
            'ogTitle' => "{$title} — {$brandName}",
            'ogDescription' => '',
            'ogSiteName' => $brandName,
            'ogUrl' => $baseUrl,
            'ogImage' => '',
            'ogType' => 'website',
            'twitterCard' => 'summary',
            'jsonLd' => null,
        ];
    }

    public function resolveBaseUrl(string $configured): string
    {
        $raw = trim($configured) !== '' ? trim($configured) : (string) config('app.url', 'http://localhost:8000');

        return rtrim($raw, '/');
    }

    public function resolveAbsoluteUrl(string $pathOrUrl, string $baseUrl): string
    {
        $trimmed = trim($pathOrUrl);
        if ($trimmed === '') {
            return '';
        }

        if (preg_match('/^https?:\/\//i', $trimmed) === 1) {
            return $trimmed;
        }

        $relative = str_starts_with($trimmed, '/') ? $trimmed : "/{$trimmed}";

        return "{$baseUrl}{$relative}";
    }
}
