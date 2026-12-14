const UPLOAD_PREFIX = '/storage/uploads/';

/** Grid-size WebP the server builds on upload; other URLs are returned unchanged. */
export function thumbUrl(url: string): string {
    if (!url?.startsWith(UPLOAD_PREFIX) || url.includes('/thumbs/')) return url;
    const name = url.slice(UPLOAD_PREFIX.length).replace(/\.[^.]+$/, '');
    return `${UPLOAD_PREFIX}thumbs/${name}.webp`;
}

/** Thumbnail not built yet (old upload, AVIF without GD support): show the original. */
export function useOriginal(event: Event, url: string): void {
    const img = event.target as HTMLImageElement;
    if (img.getAttribute('src') !== url) img.src = url;
}
