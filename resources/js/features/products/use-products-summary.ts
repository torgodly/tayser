import { useTranslation } from 'react-i18next';

import { formatDate, formatNumber } from '@/lib/format';

import type { PriceNotice } from './price-notice';
import type { ProductsPageProps } from './types';

/**
 * The header's line (MW-2.0): «214 منتجاً · آخر تحديث اليوم 9:00 ص», or, with a price notice, «· تنبيه سعر واحد»
 * (4103:43087) or «· عُدّل سعر واحد اليوم» (4103:43242). The count waits for the deferred KPIs.
 */
export function useProductsSummary(
    page: ProductsPageProps,
    notice: PriceNotice | null,
): string {
    const { t, i18n } = useTranslation('products');
    const total = page.counts?.all ?? page.products.meta.total;
    const count = (key: string, value: number) =>
        t(key, { count: value, formatted: formatNumber(value, i18n.language) });
    const parts = [count('summary.products', total)];

    if (notice?.kind === 'check') {
        parts.push(count('summary.price_checks', 1));
    } else if (
        page.counts !== undefined &&
        page.counts.price_changed_today > 0
    ) {
        parts.push(
            count('summary.changed_today', page.counts.price_changed_today),
        );
    } else if (page.counts !== undefined) {
        parts.push(
            t('summary.refreshed', {
                time: formatDate(page.counts.refreshed_at, i18n.language, {
                    timeStyle: 'short',
                }),
            }),
        );
    }

    return parts.join(' · ');
}
