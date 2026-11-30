import type { TFunction } from 'i18next';

import type { SummaryEntry } from '@/components/summary-list';
import { formatDate, formatMoney } from '@/lib/format';

import type { HandoverOrder } from './use-handover';

/**
 * The rows of «الرمز صحيح» (4113:20116: الطلب / المنتج / الحالة «جاهز للتسليم», or the order's own status such as «مع السائق») and «تم التسليم» (4132:43253:
 * الطلب / المنتج / «أول تحويل» in brand); a cash order shows the amount to take instead.
 */
export function handoverRows(
    t: TFunction,
    order: HandoverOrder,
    done: boolean,
    locale: string,
): SummaryEntry[] {
    const cash = order.cash_to_collect_amount;
    const entries: SummaryEntry[] = [
        {
            id: 'order',
            label: t('rows.order'),
            value: <bdi>{order.reference}</bdi>,
        },
        {
            id: 'product',
            label: t('rows.product'),
            value: <bdi>{order.items.map((item) => item.name).join('، ')}</bdi>,
        },
    ];

    if (cash !== null) {
        entries.push({
            id: 'cash',
            label: t('rows.cash'),
            value: formatMoney(cash, locale),
            emphasis: true,
        });
    } else if (done && order.first_transfer_on) {
        entries.push({
            id: 'transfer',
            label: t('rows.first_transfer'),
            value: formatDate(order.first_transfer_on, locale, {
                day: 'numeric',
                month: 'long',
                year: 'numeric',
            }),
            emphasis: true,
        });
    }

    if (!done) {
        entries.push({
            id: 'status',
            label: t('rows.status'),
            // «جاهز للتسليم» as drawn for a ready order; any other (an order out with the driver) shows its own status.
            value:
                order.status === 'ready'
                    ? t('preview.ready')
                    : order.status_label,
            emphasis: true,
        });
    }

    return entries;
}
