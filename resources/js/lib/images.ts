/**
 * Longest side, in pixels, of the photos sent to the server.
 */
export const MAX_IMAGE_SIDE = 1600;

const RESIZABLE = [
    'image/jpeg',
    'image/png',
    'image/webp',
    'image/heic',
    'image/heif',
];

/**
 * Reduces a photo to 1600 px on its longest side (JPEG, 85 %) before it is uploaded,
 * which saves data in the port. PDFs, small images and formats the browser cannot
 * decode are returned as they are.
 */
export async function shrinkImage(
    file: File,
    maxSide = MAX_IMAGE_SIDE,
): Promise<File> {
    if (!RESIZABLE.includes(file.type.toLowerCase())) {
        return file;
    }

    let bitmap: ImageBitmap;

    try {
        bitmap = await createImageBitmap(file, {
            imageOrientation: 'from-image',
        });
    } catch {
        return file;
    }

    const scale = Math.min(1, maxSide / Math.max(bitmap.width, bitmap.height));

    if (scale === 1 && file.type === 'image/jpeg') {
        bitmap.close();

        return file;
    }

    const canvas = document.createElement('canvas');
    canvas.width = Math.round(bitmap.width * scale);
    canvas.height = Math.round(bitmap.height * scale);

    const context = canvas.getContext('2d');

    if (!context) {
        bitmap.close();

        return file;
    }

    // Transparent PNGs get a white background instead of a black one.
    context.fillStyle = '#ffffff';
    context.fillRect(0, 0, canvas.width, canvas.height);
    context.drawImage(bitmap, 0, 0, canvas.width, canvas.height);
    bitmap.close();

    const blob = await new Promise<Blob | null>((resolve) =>
        canvas.toBlob(resolve, 'image/jpeg', 0.85),
    );

    if (!blob || blob.size >= file.size) {
        return file;
    }

    const name = file.name.replace(/\.[^.]+$/, '') + '.jpg';

    return new File([blob], name, {
        type: 'image/jpeg',
        lastModified: file.lastModified,
    });
}

/**
 * Shrinks several photos one after the other (keeps memory low on phones).
 */
export async function shrinkImages(files: File[]): Promise<File[]> {
    const result: File[] = [];

    for (const file of files) {
        result.push(await shrinkImage(file));
    }

    return result;
}
