import { useTranslation } from 'react-i18next';

import { FileDropzone } from '@/components/file-dropzone';

export const PHOTO_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

const MAX_PHOTOS = 5;

/**
 * The inspection photos of a rejection or a dispute (MW-5.2, MW-5.4): up to 5 JPG, PNG or WebP images of 5 MB each,
 * the count of those attached, and the server's message about them.
 */
export function PhotoPicker({
    photos,
    error,
    onChange,
}: {
    photos: File[];
    error: string | undefined;
    onChange: (photos: File[]) => void;
}) {
    const { t } = useTranslation('replacements');

    return (
        <div className="flex flex-col gap-2">
            <FileDropzone
                action={t('reject.attach')}
                hint={t('reject.attach_hint')}
                accept={PHOTO_TYPES}
                maxSizeBytes={5 * 1024 * 1024}
                multiple
                error={error}
                onFilesAccepted={(files) =>
                    onChange([...photos, ...files].slice(0, MAX_PHOTOS))
                }
            />
            <p aria-live="polite" className="text-xs text-muted-foreground">
                {t('reject.photos_count', { count: photos.length })}
            </p>
        </div>
    );
}
