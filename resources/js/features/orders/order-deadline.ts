import type { TFunction } from 'i18next';

import { secondsBetween } from '@/hooks/use-now';
import { formatDate, formatRelativeDateTime } from '@/lib/format';

import type { OrderRow } from './types';

/** Under two hours left, the deadline turns Text/Warning and the list warns (MW-3.0 «مهلة تقترب»). */
export const DUE_SOON_SECONDS = 2 * 3600;

/** Whether the merchant still has to answer: new, or held from new. */
export const awaitsReply = (order: Pick<OrderRow, 'status' | 'held_from'>) =>
    order.status === 'new' ||
    (order.status === 'on_hold' && order.held_from === 'new');

/** Whether the order's response window is over (awaiting a reply, deadline not paused): the server refuses a decision. */
export const deadlinePassed = (
    order: Pick<
        OrderRow,
        'status' | 'held_from' | 'deadline_paused' | 'respond_by'
    >,
    now: number,
) =>
    awaitsReply(order) &&
    !order.deadline_paused &&
    secondsBetween(now, order.respond_by) === 0;

/** «يتبقى 18 ساعة», «يتبقى 40 دقيقة» under an hour, «انتهت المهلة» at zero. */
export function timeLeft(t: TFunction, seconds: number): string {
    if (seconds <= 0) {
        return t('orders:deadline.passed');
    }

    return seconds < 3600
        ? t('orders:deadline.minutes', { count: Math.ceil(seconds / 60) })
        : t('orders:deadline.hours', { count: Math.ceil(seconds / 3600) });
}

/** The day part of «قبلته أمس»: «اليوم» / «أمس», else the date. */
function day(value: string, locale: string): string {
    return formatRelativeDateTime(value, locale).split(' · ')[0] ?? value;
}

/**
 * The «المهلة» column (MW-3.0): the time left while the merchant has to answer (live), and once answered what
 * happened when: «قبلته أمس» / «قُبل تلقائياً · أمس», «جاهز منذ ساعة», «سلّم 19 نوفمبر», or why it closed.
 */
export function deadlineText(
    t: TFunction,
    order: OrderRow,
    now: number,
    locale: string,
): string {
    const seconds = secondsBetween(now, order.respond_by);

    if (order.deadline_paused) {
        return t('orders:deadline.paused');
    }

    if (awaitsReply(order)) {
        return timeLeft(t, seconds);
    }

    if (order.closed_at !== null) {
        const reason =
            order.status === 'cancelled_by_customer'
                ? 'cancelled'
                : (order.rejection_reason ?? 'other');

        return t(
            [
                `orders:deadline.closed.${reason}`,
                'orders:deadline.closed.other',
            ],
            { context: order.customer_gender ?? undefined },
        );
    }

    if (order.delivered_at !== null) {
        return t('orders:deadline.delivered', {
            date: formatDate(order.delivered_at, locale, {
                day: 'numeric',
                month: 'long',
            }),
        });
    }

    if (order.status === 'with_driver') {
        return t('orders:deadline.with_driver');
    }

    if (order.ready_at !== null) {
        const minutes = Math.max(
            1,
            Math.floor((now - Date.parse(order.ready_at)) / 60_000),
        );

        if (minutes < 60) {
            return t('orders:deadline.ready_minutes', { count: minutes });
        }

        return minutes < 1440
            ? t('orders:deadline.ready_hours', {
                  count: Math.floor(minutes / 60),
              })
            : t('orders:deadline.ready_days', {
                  count: Math.floor(minutes / 1440),
              });
    }

    if (order.status === 'partially_rejected') {
        return t('orders:deadline.partial');
    }

    return order.accepted_at === null
        ? ''
        : t(
              order.auto_accepted
                  ? 'orders:deadline.auto_accepted'
                  : 'orders:deadline.accepted',
              { day: day(order.accepted_at, locale) },
          );
}
