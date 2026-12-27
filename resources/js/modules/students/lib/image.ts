/** Shrink a phone photo before upload, so it is quick on mobile data. */
export async function shrinkPhoto(file: File, maxSize = 600): Promise<File> {
    const bitmap = await createImageBitmap(file);
    const scale = Math.min(1, maxSize / Math.max(bitmap.width, bitmap.height));
    const canvas = document.createElement('canvas');
    canvas.width = Math.round(bitmap.width * scale);
    canvas.height = Math.round(bitmap.height * scale);
    const context = canvas.getContext('2d');

    if (!context) {
        throw new Error('The photo could not be read.');
    }

    // JPEG has no transparency; without this, clear areas turn black.
    context.fillStyle = '#fff';
    context.fillRect(0, 0, canvas.width, canvas.height);
    context.drawImage(bitmap, 0, 0, canvas.width, canvas.height);
    bitmap.close();

    const blob = await new Promise<Blob | null>((resolve) =>
        canvas.toBlob(resolve, 'image/jpeg', 0.85),
    );

    if (!blob) {
        throw new Error('The photo could not be read.');
    }

    return new File([blob], 'photo.jpg', { type: 'image/jpeg' });
}
