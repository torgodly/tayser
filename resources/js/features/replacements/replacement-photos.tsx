import { useTranslation } from 'react-i18next';

/**
 * The customer's defect photos, and the store's inspection photos once taken, as 64 px thumbnails that open full size
 * in a new tab (not drawn in Figma's panel; the store decides on them).
 */
export function ReplacementPhotos({
    photos,
}: {
    photos: { customer: string[]; inspection: string[] };
}) {
    const { t } = useTranslation('replacements');
    const all = [
        ...photos.customer.map((url, index) => ({
            url,
            label: t('panel.photo', { number: index + 1 }),
        })),
        ...photos.inspection.map((url, index) => ({
            url,
            label: t('panel.inspection_photo', { number: index + 1 }),
        })),
    ];

    if (all.length === 0) {
        return null;
    }

    return (
        <ul className="flex flex-wrap gap-2">
            {all.map((photo) => (
                <li key={photo.url}>
                    <a
                        href={photo.url}
                        target="_blank"
                        rel="noreferrer"
                        className="block size-16 overflow-hidden rounded-lg border border-border outline-none focus-visible:shadow-focus"
                    >
                        <img
                            src={photo.url}
                            alt={photo.label}
                            className="size-full object-cover"
                        />
                    </a>
                </li>
            ))}
        </ul>
    );
}
