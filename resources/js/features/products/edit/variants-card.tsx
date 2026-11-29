import { useTranslation } from 'react-i18next';

import { formatMoney, formatNumber } from '@/lib/format';

import type { ProductVariant } from '../types';

/**
 * «الخيارات وأسعارها» (MW-2.1 4119:25967): Background/Subtle card, radius 20, p16; each variant's options at the
 * start and «سعرك … · للزبون … · 4 قطع» at the end (the customer price from the server's quote).
 */
export function VariantsCard({ variants }: { variants: ProductVariant[] }) {
    const { t, i18n } = useTranslation('products');
    const money = (dirham: number | null) =>
        dirham === null
            ? t('options.no_price')
            : formatMoney(dirham, i18n.language);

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
                            className="flex items-center justify-between gap-4"
                        >
                            <bdi className="text-foreground-secondary">
                                {variant.label || t('options.single')}
                            </bdi>
                            <span className="font-medium text-foreground">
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
                        </li>
                    );
                })}
            </ul>
        </section>
    );
}
