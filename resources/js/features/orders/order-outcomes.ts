import {
    CancelCircleIcon,
    CheckmarkCircle02Icon,
    Clock01Icon,
} from '@hugeicons/core-free-icons';
import type { TFunction } from 'i18next';

import type { ResultTone } from '@/components/result-panel';
import type { SummaryEntry } from '@/components/summary-list';
import type { IconProps } from '@/components/ui/icon';
import { formatRelativeDateTime } from '@/lib/format';

import { fulfilmentText, planText } from './order-summary';
import type { OrderDetails } from './types';

export type OutcomeKind =
    | 'accepted'
    | 'partial'
    | 'rejected'
    | 'auto_rejected'
    | 'cancelled';

export type Outcome = {
    title: string;
    icon: IconProps['icon'];
    tone: ResultTone;
    heading: string;
    description: string;
    entries: SummaryEntry[];
};

/** Which closed-order window an order opens (MW-3.4): auto-rejected, cancelled by the customer, or rejected. */
export function closedKind(order: OrderDetails): OutcomeKind | null {
    switch (order.status) {
        case 'auto_rejected':
            return 'auto_rejected';
        case 'cancelled_by_customer':
            return 'cancelled';
        case 'rejected':
            return 'rejected';
        default:
            return null;
    }
}

/**
 * The outcome windows' content: «تم القبول» (4148:57413), «قبول جزئي» (4148:58392), «تم الرفض» (4148:59189),
 * «رفض تلقائي» (4148:59672) and «إلغاء من الزبون» (4148:60463): the tone circle, the heading naming the customer (in
 * agreement with their gender), what happened (products by their noun: «رفضنا السماعات وقبلنا الجوال»), and the rows (the order, then the status and collection, the accepted products and the new installment,
 * the reason, or the product and when it ended; the date-like value in Text/Brand).
 */
export function outcome(
    t: TFunction,
    kind: OutcomeKind,
    order: OrderDetails,
    locale: string,
    hours: number,
): Outcome {
    const row = (
        id: string,
        label: string,
        value: string,
        emphasis = false,
    ): SummaryEntry => ({
        id,
        label: t(`orders:results.${label}`),
        value,
        emphasis,
    });
    const reference = row('order', 'order', order.reference);
    const lines = order.items.filter((item) => item.status !== 'rejected');
    const dropped = order.items.filter((item) => item.status === 'rejected');
    const products = order.items.map((item) => item.name).join(' + ');
    const name = order.customer_first_name;
    // Arabic agreement with the customer: «ألغت رحاب الطلب», «أعدنا لها المتاح».
    const context = order.customer_gender ?? undefined;
    const nouns = (items: OrderDetails['items']) =>
        items.map((item) => item.noun ?? item.name).join(' + ');
    const reason = order.rejection_reason ?? 'other';
    const closed =
        order.closed_at === null
            ? ''
            : formatRelativeDateTime(order.closed_at, locale);
    const base = {
        title: t(`orders:results.${kind}_title`),
        heading: t(`orders:results.${kind}_heading`, { name, context }),
    };

    switch (kind) {
        case 'accepted':
            return {
                ...base,
                icon: CheckmarkCircle02Icon,
                tone: 'success',
                description: t('orders:results.accepted_description'),
                entries: [
                    reference,
                    row('status', 'status', t('orders:status.accepted')),
                    row(
                        'fulfilment',
                        'fulfilment',
                        fulfilmentText(t, order),
                        true,
                    ),
                ],
            };
        case 'partial':
            return {
                ...base,
                icon: CheckmarkCircle02Icon,
                tone: 'info',
                description: t('orders:results.partial_description', {
                    rejected: nouns(dropped),
                    kept: nouns(lines),
                    context,
                }),
                entries: [
                    reference,
                    row(
                        'kept',
                        'kept',
                        lines.map((item) => item.name).join(' + '),
                    ),
                    row(
                        'installment',
                        'new_installment',
                        planText(t, order, locale),
                        true,
                    ),
                ],
            };
        case 'auto_rejected':
            return {
                ...base,
                icon: Clock01Icon,
                tone: 'danger',
                description: t('orders:results.auto_rejected_description', {
                    hours,
                }),
                entries: [
                    reference,
                    row('product', 'product', products),
                    row('ended', 'deadline_ended', closed, true),
                ],
            };
        case 'cancelled':
            return {
                ...base,
                icon: CancelCircleIcon,
                tone: 'warning',
                description: t('orders:results.cancelled_description', {
                    context,
                }),
                entries: [
                    reference,
                    row('product', 'product', products),
                    row('at', 'cancelled_at', closed, true),
                ],
            };
        default:
            return {
                ...base,
                icon: CancelCircleIcon,
                tone: 'danger',
                description: t('orders:results.rejected_description', {
                    name,
                    context,
                }),
                entries: [
                    reference,
                    row(
                        'reason',
                        'reason',
                        t([
                            `orders:reasons.${reason}`,
                            `orders:deadline.closed.${reason}`,
                            'orders:reasons.other',
                        ]),
                    ),
                ],
            };
    }
}
