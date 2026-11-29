import { router } from '@inertiajs/react';
import { useId } from 'react';
import { useTranslation } from 'react-i18next';

import { Switch } from '@/components/ui/switch';
import merchant from '@/routes/merchant';

import type { ProductDetails } from '../types';

/**
 * «منشور» (MW-2.1 4103:41129): on for a published product (hidden by itself when it sells out everywhere). Turning
 * it on opens the pre-publish review; turning it off archives, after its confirmation. A product Tayser hid stays
 * off until Tayser restores it.
 */
export function PublishSwitch({
    product,
    onArchive,
}: {
    product: ProductDetails;
    onArchive: () => void;
}) {
    const { t } = useTranslation('products');
    const id = useId();
    const published = product.status === 'published';

    return (
        <div className="flex items-center gap-3">
            <div className="flex flex-1 flex-col gap-0.5">
                <label
                    htmlFor={id}
                    className="text-sm font-medium text-foreground"
                >
                    {t('edit.published')}
                </label>
                <p id={`${id}-hint`} className="text-xs text-muted-foreground">
                    {t(
                        product.hidden_by_tayser
                            ? 'edit.hidden_by_tayser'
                            : 'edit.published_hint',
                    )}
                </p>
            </div>
            <Switch
                id={id}
                aria-describedby={`${id}-hint`}
                checked={published}
                disabled={product.hidden_by_tayser}
                onCheckedChange={(checked) =>
                    checked
                        ? router.get(
                              merchant.products.url({
                                  query: { review: product.public_id },
                              }),
                              {},
                              { preserveScroll: true },
                          )
                        : onArchive()
                }
            />
        </div>
    );
}
