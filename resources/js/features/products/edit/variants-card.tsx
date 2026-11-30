import { router } from '@inertiajs/react';
import { Delete02Icon } from '@hugeicons/core-free-icons';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';

import { FormMessage } from '@/components/form-message';
import { Button } from '@/components/ui/button';
import { Icon } from '@/components/ui/icon';
import { formatAmount, formatNumber } from '@/lib/format';
import merchant from '@/routes/merchant';

import type { ProductVariant } from '../types';

/**
 * «الخيارات وأسعارها» (MW-2.1 4119:25967): Background/Subtle card, radius 20, p16; each variant on one line, its
 * options at the start («أسود · 256GB», colour first) and «سعرك 3,750 · للزبون 4,500 · 4 قطع» at the end, with a
 * trash to remove it. The server refuses the last variant, reserved pieces or an open order, and says why here.
 */
export function VariantsCard({
    product,
    variants,
    order,
}: {
    product: string;
    variants: ProductVariant[];
    order: string[];
}) {
    const { t, i18n } = useTranslation('products');
    const [error, setError] = useState<string | null>(null);
    const [busy, setBusy] = useState<string | null>(null);
    const money = (dirham: number | null) =>
        dirham === null
            ? t('options.no_price')
            : formatAmount(dirham, i18n.language, {
                  decimals: dirham % 1000 === 0 ? 0 : 2,
              });
    const label = (variant: ProductVariant) =>
        Object.entries(variant.options)
            .sort(([a], [b]) => order.indexOf(a) - order.indexOf(b))
            .map(([, value]) => value)
            .join(' · ') || t('options.single');
    const remove = (variant: ProductVariant) =>
        router.delete(
            merchant.products.variants.destroy.url({
                product,
                variant: variant.public_id,
            }),
            {
                preserveScroll: true,
                preserveState: true,
                onStart: () => setBusy(variant.public_id),
                onFinish: () => setBusy(null),
                onSuccess: () => setError(null),
                onError: (errors) => setError(Object.values(errors)[0] ?? null),
            },
        );

    return (
        <section
            aria-labelledby="variants-heading"
            className="flex flex-col gap-3 rounded-2xl bg-subtle p-4"
        >
            <h3
                id="variants-heading"
                className="text-base font-bold text-foreground"
            >
                {t('options.variants')}
            </h3>
            <ul className="flex flex-col gap-3 text-sm">
                {variants.map((variant) => {
                    const pieces = variant.stocks.reduce(
                        (sum, line) => sum + line.available,
                        0,
                    );

                    return (
                        <li
                            key={variant.public_id}
                            className="flex items-center gap-3"
                        >
                            <bdi className="min-w-0 flex-1 truncate text-foreground-secondary">
                                {label(variant)}
                            </bdi>
                            <span className="shrink-0 font-medium whitespace-nowrap text-foreground">
                                {[
                                    t('options.yours', {
                                        price: money(variant.price),
                                    }),
                                    t('options.customer', {
                                        price: money(
                                            variant.quote.installment_price ??
                                                variant.quote.cash_price,
                                        ),
                                    }),
                                    t('options.pieces', {
                                        count: pieces,
                                        formatted: formatNumber(
                                            pieces,
                                            i18n.language,
                                        ),
                                    }),
                                ].join(' · ')}
                            </span>
                            <Button
                                variant="ghost"
                                size="icon-sm"
                                className="-me-1.5 shrink-0"
                                loading={busy === variant.public_id}
                                aria-label={t('options.remove_variant', {
                                    label: label(variant),
                                })}
                                onClick={() => remove(variant)}
                            >
                                <Icon icon={Delete02Icon} />
                            </Button>
                        </li>
                    );
                })}
            </ul>
            {error !== null && <FormMessage>{error}</FormMessage>}
        </section>
    );
}
