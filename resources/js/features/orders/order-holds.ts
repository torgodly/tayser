import {
    Alert02Icon,
    BankIcon,
    PackageOutOfStockIcon,
} from '@hugeicons/core-free-icons';
import type { TFunction } from 'i18next';

import type { SummaryEntry } from '@/components/summary-list';
import type { IconProps } from '@/components/ui/icon';
import { secondsBetween } from '@/hooks/use-now';
import { formatMoney } from '@/lib/format';

import { timeLeft } from './order-deadline';
import type { OrderDetails } from './types';

export type HoldContent = {
    title: string;
    icon: IconProps['icon'];
    heading: string;
    description: string;
    entries: SummaryEntry[];
};

/**
 * What a held order's window says (MW-3.4): «تغيّر المتاح» (4148:60713) with the monthly difference only, never the
 * customer's available amount; «نفد المخزون» (4148:60963) naming the product by its noun in agreement («نفدت الغسالة»)
 * and the branch that has it in counted pieces («قطعتان»); «تعذّر القبول» (4148:61469) with the deadline paused and
 * the next automatic retry; any other hold with the server's explanation.
 */
export function holdContent(
    t: TFunction,
    order: OrderDetails,
    seconds: number,
    locale: string,
    now: number,
): HoldContent {
    const hold = order.hold;
    const reference: SummaryEntry = {
        id: 'order',
        label: t('orders:holds.order'),
        value: order.reference,
    };
    const row = (
        id: string,
        label: string,
        value: string,
        emphasis = false,
    ): SummaryEntry => ({
        id,
        label: t(`orders:holds.${label}`),
        value,
        emphasis,
    });

    if (hold?.reason === 'capacity_changed') {
        const difference = formatMoney(hold.difference_amount ?? 0, locale);

        return {
            title: t('orders:holds.capacity_changed.title'),
            icon: Alert02Icon,
            heading: t('orders:holds.capacity_changed.heading'),
            description: t('orders:holds.capacity_changed.description', {
                difference,
                hours: Math.max(1, Math.ceil(seconds / 3600)),
            }),
            entries: [
                reference,
                row(
                    'difference',
                    'capacity_changed.difference',
                    t('orders:holds.capacity_changed.difference_value', {
                        amount: difference,
                    }),
                ),
                row(
                    'deadline',
                    'capacity_changed.customer_deadline',
                    timeLeft(t, seconds),
                    true,
                ),
            ],
        };
    }

    if (hold?.reason === 'out_of_stock') {
        const other = hold.transfer_branches[0];
        const item = hold.sold_out_item ?? '';
        const noun = hold.sold_out?.noun ?? null;

        return {
            title: t('orders:holds.out_of_stock.title'),
            icon: PackageOutOfStockIcon,
            heading:
                noun === null
                    ? t('orders:holds.out_of_stock.heading', {
                          branch: order.branch.name,
                      })
                    : t('orders:holds.out_of_stock.heading_noun', {
                          noun,
                          branch: order.branch.name,
                          context:
                              hold.sold_out?.grammatical_gender ?? undefined,
                      }),
            description:
                other === undefined
                    ? t('orders:holds.out_of_stock.description_none')
                    : t('orders:holds.out_of_stock.description', {
                          other: other.name,
                          pieces: t('orders:holds.pieces', {
                              count: other.available,
                          }),
                      }),
            entries: [
                reference,
                row('product', 'out_of_stock.product', item),
                ...(other === undefined
                    ? []
                    : [
                          row(
                              'at',
                              'out_of_stock.available_at',
                              t('orders:holds.out_of_stock.available_value', {
                                  branch: other.name,
                                  count: other.available,
                              }),
                              true,
                          ),
                      ]),
            ],
        };
    }

    if (hold?.reason === 'bank_unreachable') {
        const retry = hold.next_retry_at;

        return {
            title: t('orders:holds.bank_unreachable.title'),
            icon: BankIcon,
            heading: t('orders:holds.bank_unreachable.heading'),
            description: t('orders:holds.bank_unreachable.description'),
            entries: [
                reference,
                row(
                    'deadline',
                    'bank_unreachable.deadline',
                    t('orders:holds.bank_unreachable.paused'),
                ),
                ...(retry === null
                    ? []
                    : [
                          row(
                              'retry',
                              'bank_unreachable.next_retry',
                              t('orders:holds.bank_unreachable.next_retry_in', {
                                  count: Math.max(
                                      1,
                                      Math.ceil(
                                          secondsBetween(now, retry) / 60,
                                      ),
                                  ),
                              }),
                              true,
                          ),
                      ]),
            ],
        };
    }

    return {
        title: t('orders:holds.other.title'),
        icon: Alert02Icon,
        heading: t('orders:holds.other.heading'),
        description: order.hold_explanation ?? '',
        entries: [
            reference,
            row(
                'reason',
                'other.reason',
                t(`orders:hold_reasons.${hold?.reason ?? 'not_on_sale'}`),
            ),
        ],
    };
}
