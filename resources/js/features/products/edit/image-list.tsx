import { router } from '@inertiajs/react';
import {
    Delete02Icon,
    Image02Icon,
    ImageAdd01Icon,
} from '@hugeicons/core-free-icons';
import { useId, useState } from 'react';
import { useTranslation } from 'react-i18next';

import { Button, buttonVariants } from '@/components/ui/button';
import { FormMessage } from '@/components/form-message';
import { Icon } from '@/components/ui/icon';
import { formatNumber } from '@/lib/format';
import merchant from '@/routes/merchant';

import type { ProductImage } from '../types';

/**
 * The product's images in MW-2.1 (4103:41129): a card per file (brand image glyph, name, size, delete), and «إضافة
 * صورة» for JPEG, PNG or WebP up to 5 MB. Each change saves at once.
 */
export function ImageList({
    product,
    images,
}: {
    product: string;
    images: ProductImage[];
}) {
    const { t, i18n } = useTranslation('products');
    const inputId = useId();
    const [error, setError] = useState<string | null>(null);
    const [busy, setBusy] = useState(false);
    const options = {
        preserveScroll: true,
        preserveState: true,
        onStart: () => setBusy(true),
        onFinish: () => setBusy(false),
        onError: (errors: Record<string, string>) =>
            setError(errors.image ?? Object.values(errors)[0] ?? null),
        onSuccess: () => setError(null),
    };

    return (
        <section aria-label={t('edit.images')} className="flex flex-col gap-3">
            <ul className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                {images.map((image) => (
                    <li
                        key={image.uuid}
                        className="flex items-center gap-3 rounded-lg border border-border p-3"
                    >
                        <span className="flex size-10 shrink-0 items-center justify-center rounded-md bg-brand-subtle text-icon-brand">
                            <Icon icon={Image02Icon} size="md" />
                        </span>
                        <span className="flex min-w-0 flex-1 flex-col">
                            <bdi className="truncate text-sm font-bold text-foreground">
                                {image.name}
                            </bdi>
                            <span className="text-xs text-brand-subtle-foreground">
                                {t('edit.image_size', {
                                    size: formatNumber(
                                        Math.ceil(image.size / 1024),
                                        i18n.language,
                                    ),
                                })}
                            </span>
                        </span>
                        <Button
                            variant="ghost"
                            size="icon-sm"
                            disabled={busy}
                            aria-label={t('edit.image_remove', {
                                name: image.name,
                            })}
                            onClick={() =>
                                router.delete(
                                    merchant.products.images.destroy.url({
                                        product,
                                        media: image.uuid,
                                    }),
                                    options,
                                )
                            }
                        >
                            <Icon icon={Delete02Icon} />
                        </Button>
                    </li>
                ))}
            </ul>
            <label
                htmlFor={inputId}
                className={buttonVariants({
                    variant: 'outline',
                    size: 'sm',
                    className: 'cursor-pointer self-start',
                })}
            >
                <Icon icon={ImageAdd01Icon} />
                {t('edit.image_add')}
            </label>
            <input
                id={inputId}
                type="file"
                accept="image/jpeg,image/png,image/webp"
                className="sr-only"
                disabled={busy}
                onChange={(event) => {
                    const file = event.currentTarget.files?.[0];
                    event.currentTarget.value = '';

                    if (file !== undefined) {
                        router.post(
                            merchant.products.images.store.url(product),
                            { image: file },
                            { ...options, forceFormData: true },
                        );
                    }
                }}
            />
            {error !== null && <FormMessage>{error}</FormMessage>}
        </section>
    );
}
