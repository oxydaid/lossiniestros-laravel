export type ImageUploadPreset = 'default' | 'opengraph';

export interface CompressedImageResult {
    file: File;
    contentType: string;
    originalBytes: number;
    compressedBytes: number;
}

const PRESET_CONFIG: Record<
    ImageUploadPreset,
    {
        maxDimension: number;
        maxBytes: number;
        targetMime: 'image/webp' | 'image/jpeg';
        ext: 'webp' | 'jpg';
        fillBackground?: string;
    }
> = {
    default: {
        maxDimension: 1920,
        maxBytes: 500 * 1024, // 500 KB
        targetMime: 'image/webp',
        ext: 'webp',
    },
    opengraph: {
        maxDimension: 1200,
        maxBytes: 198 * 1024, // Strictly < 200 KB
        targetMime: 'image/jpeg',
        ext: 'jpg',
        fillBackground: '#141012',
    },
};

function canvasToBlob(
    canvas: HTMLCanvasElement,
    type: string,
    quality: number,
): Promise<Blob> {
    return new Promise((resolve, reject) => {
        canvas.toBlob(
            (blob) => {
                if (!blob) reject(new Error('Gagal mengompresi gambar.'));
                else resolve(blob);
            },
            type,
            quality,
        );
    });
}

async function encodeImage(
    bitmap: ImageBitmap,
    width: number,
    height: number,
    mime: 'image/webp' | 'image/jpeg',
    quality: number,
    fillBackground?: string,
): Promise<Blob> {
    const canvas = document.createElement('canvas');
    canvas.width = width;
    canvas.height = height;
    const ctx = canvas.getContext('2d');
    if (!ctx) throw new Error('Canvas 2D tidak tersedia.');

    if (fillBackground) {
        ctx.fillStyle = fillBackground;
        ctx.fillRect(0, 0, width, height);
    }

    ctx.imageSmoothingEnabled = true;
    ctx.imageSmoothingQuality = 'high';
    ctx.drawImage(bitmap, 0, 0, width, height);

    return canvasToBlob(canvas, mime, quality);
}

export async function prepareImageForUpload(
    file: File,
    preset: ImageUploadPreset = 'default',
): Promise<CompressedImageResult> {
    const allowed = ['image/jpeg', 'image/png', 'image/webp', 'image/avif'];
    if (!allowed.includes(file.type)) {
        throw new Error('Format file harus JPG, PNG, WebP, atau AVIF.');
    }

    const cfg = PRESET_CONFIG[preset];
    const baseName = file.name.replace(/\.[^.]+$/, '') || 'image';

    const alreadyCompatible =
        preset === 'opengraph'
            ? (file.type === 'image/jpeg' || file.type === 'image/png') &&
              file.size <= cfg.maxBytes
            : file.type === 'image/webp' && file.size <= cfg.maxBytes;

    if (alreadyCompatible) {
        const nativeExt = file.type === 'image/png' ? 'png' : cfg.ext;
        const normalizedFile = new File([file], `${baseName}.${nativeExt}`, {
            type: file.type,
        });
        return {
            file: normalizedFile,
            contentType: file.type,
            originalBytes: file.size,
            compressedBytes: file.size,
        };
    }

    const bitmap = await createImageBitmap(file);
    try {
        const baseScale = Math.min(
            1,
            cfg.maxDimension / Math.max(bitmap.width, bitmap.height),
        );
        let bestBlob: Blob | null = null;

        const scaleSteps =
            preset === 'opengraph'
                ? [1, 0.85, 0.72, 0.6, 0.48]
                : [1, 0.78, 0.6, 0.45];
        const qualitySteps =
            preset === 'opengraph'
                ? [0.86, 0.76, 0.65, 0.54, 0.42]
                : [0.85, 0.72, 0.58, 0.44];

        for (const stepScale of scaleSteps) {
            const effectiveScale = baseScale * stepScale;
            const width = Math.max(
                Math.min(320, bitmap.width),
                Math.round(bitmap.width * effectiveScale),
            );
            const height = Math.max(
                Math.min(200, bitmap.height),
                Math.round(bitmap.height * effectiveScale),
            );

            for (const quality of qualitySteps) {
                const blob = await encodeImage(
                    bitmap,
                    width,
                    height,
                    cfg.targetMime,
                    quality,
                    cfg.fillBackground,
                );
                if (!bestBlob || blob.size < bestBlob.size) {
                    bestBlob = blob;
                }
                if (blob.size <= cfg.maxBytes) {
                    const mime = blob.type || cfg.targetMime;
                    return {
                        file: new File([blob], `${baseName}.${cfg.ext}`, {
                            type: mime,
                        }),
                        contentType: mime,
                        originalBytes: file.size,
                        compressedBytes: blob.size,
                    };
                }
            }
        }

        if (
            bestBlob &&
            preset === 'default' &&
            bestBlob.size <= 4 * 1024 * 1024
        ) {
            const mime = bestBlob.type || cfg.targetMime;
            return {
                file: new File([bestBlob], `${baseName}.${cfg.ext}`, {
                    type: mime,
                }),
                contentType: mime,
                originalBytes: file.size,
                compressedBytes: bestBlob.size,
            };
        }

        throw new Error(
            preset === 'opengraph'
                ? 'Gambar Open Graph melebihi batas 200 KB setelah kompresi. Gunakan gambar dengan resolusi lebih sederhana.'
                : 'Gambar terlalu besar untuk dikompres di bawah batas upload.',
        );
    } finally {
        bitmap.close();
    }
}
