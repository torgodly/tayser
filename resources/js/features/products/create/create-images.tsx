import { useId, useState } from 'react';
import { useTranslation } from 'react-i18next';

import { FormMessage } from '@/components/form-message';

import { ImageTiles } from '../image-tiles';

/**
 * «الصور» of a new product (MW-2.2 4103:42271): 110 px previews of the chosen files and a dashed «أضف صورة» tile;
 * at least one image is needed to publish, a white background preferred. Files upload with the form.
 */
export function CreateImages({
    error,
    onChange,
}: {
    error?: string;
    onChange: (files: File[]) => void;
}) {
    const { t } = useTranslation('products');
    const titleId = useId();
    const [items, setItems] = useState<{ file: File; url: string }[]>([]);
    const update = (next: { file: File; url: string }[]) => {
        setItems(next);
        onChange(next.map((item) => item.file));
    };

    return (
        <section aria-labelledby={titleId} className="flex flex-col gap-3">
            <div className="flex flex-col gap-0.5">
                <h3
                    id={titleId}
                    className="text-base font-bold text-foreground"
                >
                    {t('create.images')}
                </h3>
                <p className="text-xs text-muted-foreground">
                    {t('create.images_hint')}
                </p>
            </div>
            <ImageTiles
                items={items.map(({ url }, index) => ({
                    key: url,
                    url,
                    alt: t('create.image_alt', { number: index + 1 }),
                }))}
                addLabel={t('create.image_add')}
                removeLabel={(alt) => t('create.image_remove', { name: alt })}
                onAdd={(files) =>
                    update(
                        [
                            ...items,
                            ...files.map((file) => ({
                                file,
                                url: URL.createObjectURL(file),
                            })),
                        ].slice(0, 8),
                    )
                }
                onRemove={(key) => {
                    URL.revokeObjectURL(key);
                    update(items.filter((item) => item.url !== key));
                }}
            />
            {error !== undefined && <FormMessage>{error}</FormMessage>}
        </section>
    );
}
