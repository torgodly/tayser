import { router } from '@inertiajs/react';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';

import { FormMessage } from '@/components/form-message';
import merchant from '@/routes/merchant';

import { ImageTiles } from '../image-tiles';
import type { BundleRow } from '../types';

const SLOTS = 3;

/**
 * «صورة الباقة» (MW-2.4 4119:27082): the dashed add tile first, then up to three 100 px images (Background/Subtle
 * placeholders until then). A saved bundle's images upload and delete at once; a new bundle's files go with
 * «انشر الباقة».
 */
export function BundleImages({
    bundle,
    onFiles,
}: {
    bundle: BundleRow | null;
    onFiles: (files: File[]) => void;
}) {
    const { t } = useTranslation('products');
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const [local, setLocal] = useState<{ file: File; url: string }[]>([]);
    const keep = (next: { file: File; url: string }[]) => {
        setLocal(next);
        onFiles(next.map((item) => item.file));
    };
    const options = {
        preserveScroll: true,
        preserveState: true,
        only: ['bundles'],
        onStart: () => setBusy(true),
        onFinish: () => setBusy(false),
        onSuccess: () => setError(null),
        onError: (errors: Record<string, string>) =>
            setError(errors.image ?? Object.values(errors)[0] ?? null),
    };
    const items =
        bundle === null
            ? local.map((item) => ({
                  key: item.url,
                  url: item.url,
                  alt: item.file.name,
              }))
            : bundle.images.map((image) => ({
                  key: image.uuid,
                  url: image.url,
                  alt: image.name,
              }));

    return (
        <div className="flex flex-col gap-2">
            <ImageTiles
                items={items}
                slots={SLOTS}
                addAt="start"
                busy={busy}
                className="size-25"
                addLabel={t('bundles.image_add')}
                removeLabel={(alt) => t('create.image_remove', { name: alt })}
                onAdd={(added) => {
                    if (bundle === null) {
                        keep(
                            [
                                ...local,
                                ...added.map((file) => ({
                                    file,
                                    url: URL.createObjectURL(file),
                                })),
                            ].slice(0, SLOTS),
                        );
                    } else if (added[0] !== undefined) {
                        router.post(
                            merchant.bundles.images.store.url(bundle.public_id),
                            { image: added[0] },
                            { ...options, forceFormData: true },
                        );
                    }
                }}
                onRemove={(key) =>
                    bundle === null
                        ? keep(local.filter((item) => item.url !== key))
                        : router.delete(
                              merchant.bundles.images.destroy.url({
                                  bundle: bundle.public_id,
                                  media: key,
                              }),
                              options,
                          )
                }
            />
            {error !== null && <FormMessage>{error}</FormMessage>}
        </div>
    );
}
