export interface CompressImageOptions {
    maxDimension?: number;
    quality?: number;
    maxBytes?: number;
}

function canvasToBlob(canvas: HTMLCanvasElement, mime: string, quality: number): Promise<Blob | null> {
    return new Promise((resolve) => {
        canvas.toBlob((blob) => resolve(blob), mime, quality);
    });
}

/**
 * Resize and compress an image client-side via HTML5 Canvas API before upload.
 */
export async function compressImage(
    file: File,
    options: CompressImageOptions = {},
): Promise<File> {
    const maxDimension = options.maxDimension ?? 1280;
    const initialQuality = options.quality ?? 0.78;
    const maxBytes = options.maxBytes ?? 250 * 1024;

    const bitmap = await createImageBitmap(file);
    try {
        const scale = Math.min(1, maxDimension / Math.max(bitmap.width, bitmap.height));
        const width = Math.max(1, Math.round(bitmap.width * scale));
        const height = Math.max(1, Math.round(bitmap.height * scale));

        const canvas = document.createElement('canvas');
        canvas.width = width;
        canvas.height = height;

        const ctx = canvas.getContext('2d');
        if (!ctx) {
            return file;
        }

        ctx.drawImage(bitmap, 0, 0, width, height);

        let mime = 'image/webp';
        let quality = initialQuality;
        let blob = await canvasToBlob(canvas, mime, quality);

        if (!blob || blob.type !== 'image/webp') {
            mime = 'image/jpeg';
            blob = await canvasToBlob(canvas, mime, quality);
        }

        while (blob && blob.size > maxBytes && quality > 0.45) {
            quality = Number((quality - 0.1).toFixed(2));
            blob = await canvasToBlob(canvas, mime, quality);
        }

        if (!blob) {
            return file;
        }

        const ext = mime === 'image/webp' ? 'webp' : 'jpg';
        const baseName = file.name.replace(/\.[^/.]+$/, '') || 'image';

        return new File([blob], `${baseName}.${ext}`, {
            type: mime,
            lastModified: Date.now(),
        });
    } finally {
        bitmap.close();
    }
}
