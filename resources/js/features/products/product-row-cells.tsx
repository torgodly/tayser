import { useTranslation } from 'react-i18next';

import { MoneyText } from '@/components/money-text';
import { formatAmount, formatNumber } from '@/lib/format';

import { ProductThumb } from './product-thumb';
import type { ProductRow } from './types';

/**
 * «المنتج»: the 40 px image, the name (one line, full name on hover) and «SKU … · 256GB» or «· 3 خيارات». With
 * `onOpen` the name stretches over the row, so a click anywhere opens the quick edit (keyboard users have the pencil).
 */
export function ProductCell({
    row,
    onOpen,
}: {
    row: ProductRow;
    onOpen: (() => void) | null;
}) {
    const { t } = useTranslation('products');
    const options =
        row.variants_count > 1
            ? t('quick.variants', { count: row.variants_count })
            : row.options;
    const sub = [
        row.sku === null ? null : t('table.sku', { sku: row.sku }),
        options,
    ]
        .filter((part) => part !== null)
        .join(' · ');

    return (
        <span className="flex min-w-0 items-center gap-3">
            <ProductThumb src={row.image} />
            <span className="flex min-w-0 flex-col gap-0.5">
                {onOpen === null ? (
                    <span className="truncate font-medium" title={row.name}>
                        {row.name}
                    </span>
                ) : (
                    <button
                        type="button"
                        tabIndex={-1}
                        title={row.name}
                        onClick={onOpen}
                        className="truncate text-start font-medium outline-none after:absolute after:inset-0"
                    >
                        {row.name}
                    </button>
                )}
                {sub !== '' && (
                    <bdi className="truncate text-xs text-muted-foreground">
                        {sub}
                    </bdi>
                )}
            </span>
        </span>
    );
}

/**
 * «سعرك»: the merchant's price, then «كان 3,750.00» on the day it changed (4103:43242), or «تحقق · 2,450.00» while a
 * change above 30% waits for confirmation (4103:43087; the old price stays live until then).
 */
export function PriceCell({
    row,
    changedToday,
    pending,
}: {
    row: ProductRow;
    changedToday: boolean;
    pending: number | null;
}) {
    const { t, i18n } = useTranslation('products');
    const previous = row.price_change?.previous_price ?? null;
    const sub =
        pending !== null
            ? t('table.check_price', {
                  price: formatAmount(pending, i18n.language),
              })
            : changedToday && previous !== null && previous !== row.price
              ? t('table.was', { price: formatAmount(previous, i18n.language) })
              : null;

    return (
        <span className="flex flex-col gap-0.5">
            <span className="font-medium">
                {row.price === null ? (
                    t('table.no_price')
                ) : (
                    <MoneyText dirham={row.price} />
                )}
            </span>
            {sub !== null && (
                <span className="text-xs text-muted-foreground">{sub}</span>
            )}
        </span>
    );
}

/**
 * «المتاح للبيع»: available after reservations («بعد 3 محجوزة», «نفد», «—»). In «قاربت على النفاد» the figure is
 * the low line's own, on the tab's per-branch basis, with its branch («في قرجي · 256GB»).
 */
export function AvailableCell({
    row,
    lowBasis,
}: {
    row: ProductRow;
    lowBasis: boolean;
}) {
    const { t, i18n } = useTranslation('products');
    const low = lowBasis ? row.stock.low : null;
    const figure = low?.available ?? row.stock.available;
    const sub =
        low !== null
            ? [t('table.low_at', { branch: low.branch }), low.variant]
                  .filter((part) => part !== null)
                  .join(' · ')
            : row.stock.available === 0
              ? t('table.sold_out')
              : row.stock.reserved > 0
                ? t('table.after_reserved', {
                      count: row.stock.reserved,
                      reserved: formatNumber(row.stock.reserved, i18n.language),
                  })
                : t('table.no_reserved');

    return (
        <span className="flex min-w-0 flex-col gap-0.5">
            <span className="font-medium tabular-nums">
                {formatNumber(figure, i18n.language)}
            </span>
            <span className="truncate text-xs text-muted-foreground">
                {sub}
            </span>
        </span>
    );
}
