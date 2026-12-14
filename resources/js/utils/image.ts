/**
 * For a function ref on an <img>: with SSR the picture can finish loading before hydration
 * attaches @load, so the load event never reaches Vue. This reports such an image as ready.
 */
export function isImageReady(el: unknown): boolean {
    return el instanceof HTMLImageElement && el.complete && el.naturalWidth > 0;
}
