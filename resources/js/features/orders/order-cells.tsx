import { useTranslation } from 'react-i18next';

import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import { secondsBetween, useNow } from '@/hooks/use-now';
import { cn } from '@/lib/utils';

import { awaitsReply, deadlineText, DUE_SOON_SECONDS } from './order-deadline';
import type { OrderRow } from './types';

/**
 * «الطلب» (4147:60975): the reference (a button that opens the panel) over its products, «Galaxy A55 + سماعات JBL»,
 * with « · كاش» for a cash order and « · من محلين» for the store's part of a two-store order.
 */
export function OrderCell({
    order,
    onOpen,
}: {
    order: OrderRow;
    onOpen: () => void;
}) {
    const { t } = useTranslation('orders');
    const [first = '', second] = order.items;
    const items =
        second === undefined ? first : t('table.items_more', { first, second });
    const summary = order.split
        ? t('table.split_suffix', { items })
        : order.payment_type === 'cash'
          ? t('table.cash_suffix', { items })
          : items;

    return (
        <span className="flex flex-col items-start gap-0.5">
            <button
                type="button"
                onClick={onOpen}
                data-order-trigger={order.public_id}
                aria-label={t('table.open', { reference: order.reference })}
                className="inline-flex min-h-6 items-center rounded-xs font-medium text-foreground outline-none hover:underline focus-visible:shadow-focus"
            >
                <bdi>{order.reference}</bdi>
            </button>
            <span className="text-xs text-muted-foreground">{summary}</span>
        </span>
    );
}

/** «الزبون» (4147:60974): the 32 px avatar with the first letter, the abbreviated name over the masked phone. */
export function OrderCustomerCell({
    customer,
}: {
    customer: OrderRow['customer'];
}) {
    return (
        <span className="flex items-center gap-2.5">
            <Avatar size="sm">
                <AvatarFallback>{customer.name.slice(0, 1)}</AvatarFallback>
            </Avatar>
            <span className="flex flex-col items-start gap-0.5">
                <span className="font-medium">{customer.name}</span>
                <bdi dir="ltr" className="text-xs text-muted-foreground">
                    {customer.phone}
                </bdi>
            </span>
        </span>
    );
}

/** «المهلة» (4147:60972): live while the store has to answer (the shared minute clock), in Text/Warning under two hours. */
export function OrderDeadlineCell({ order }: { order: OrderRow }) {
    const { t, i18n } = useTranslation('orders');
    const now = useNow();
    const waiting = awaitsReply(order) && !order.deadline_paused;
    const seconds = waiting ? secondsBetween(now, order.respond_by) : 0;

    return (
        <span
            className={cn(
                'font-medium',
                waiting && seconds < DUE_SOON_SECONDS
                    ? 'text-warning-subtle-foreground'
                    : 'text-foreground',
            )}
        >
            {deadlineText(t, order, now, i18n.language)}
        </span>
    );
}
