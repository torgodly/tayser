import type { TFunction } from 'i18next';

import type { TimelineEvent } from '@/components/timeline';
import {
    formatMoney,
    formatNumber,
    formatRelativeDateTime,
} from '@/lib/format';

import { currentAttempt, eventAt, stageOf } from './delivery-stage';
import { driverFirstName } from './delivery-text';
import type { DeliveryDetails } from './types';

type Step = { key: string; time?: string };

/**
 * «مراحل الطلب» (4159:61850) from where the order is on its way out: what happened (accepted, ready, out with the driver,
 * handed over, failed) with its time, the step now, and what is left (the handover with the code at the door, then the
 * bank's installments or the cash from the driver).
 */
export function deliveryTimeline(
    t: TFunction,
    order: DeliveryDetails,
    locale: string,
): TimelineEvent[] {
    const at = (value: string | null | undefined) =>
        value === null || value === undefined
            ? undefined
            : formatRelativeDateTime(value, locale);
    const attempt = currentAttempt(order);
    const amount = formatMoney(
        order.cash?.expected_amount ?? order.total_amount,
        locale,
    );
    const last: Step =
        order.payment_type === 'cash'
            ? { key: 'cash', time: amount }
            : {
                  key: 'installments',
                  time: t('delivery:timeline.installments_time', {
                      months: formatNumber(order.plan_months ?? 0, locale),
                      amount: formatMoney(order.monthly_amount ?? 0, locale),
                  }),
              };
    const accepted: Step = {
        key: 'accepted',
        time: at(
            eventAt(order, 'accepted', 'auto_accepted', 'partially_accepted'),
        ),
    };
    const ready: Step = {
        key: 'ready',
        time: at(eventAt(order, 'ready', 'delivery_rescheduled')),
    };
    const out: Step = { key: 'out', time: at(attempt?.dispatched_at) };
    const door: Step = { key: 'door', time: t('delivery:timeline.door_time') };
    const [done, current, upcoming] = ((): [Step[], Step, Step[]] => {
        switch (stageOf(order)) {
            case 'awaiting_driver':
                return [
                    [accepted, ready],
                    { key: 'assign', time: t('delivery:timeline.assign_time') },
                    [door, last],
                ];
            case 'assigned':
                return [
                    [
                        ready,
                        {
                            key: 'assigned',
                            time: t('delivery:timeline.assigned_time', {
                                driver: driverFirstName(attempt?.driver),
                                time: at(attempt?.assigned_at),
                            }),
                        },
                    ],
                    {
                        key: 'dispatch',
                        time: t('delivery:timeline.dispatch_time'),
                    },
                    [door, last],
                ];
            case 'with_driver':
                return [[ready, out], door, [last]];
            case 'failed':
                return [
                    [out, { key: 'failed', time: at(attempt?.failed_at) }],
                    {
                        key: 'reschedule',
                        time:
                            at(attempt?.customer_choice_by) === undefined
                                ? undefined
                                : t('delivery:timeline.choice_time', {
                                      time: at(attempt?.customer_choice_by),
                                  }),
                    },
                    [door, last],
                ];
            case 'in_branch':
                return [
                    [accepted, ready],
                    { key: 'branch', time: t('delivery:timeline.branch_time') },
                    [last],
                ];
            case 'awaiting_cash':
                return [
                    [
                        out,
                        {
                            key: 'delivered',
                            time: at(eventAt(order, 'delivered')),
                        },
                    ],
                    last,
                    [],
                ];
            default:
                return [
                    [
                        ready,
                        {
                            key: 'delivered',
                            time: at(eventAt(order, 'delivered')),
                        },
                        {
                            ...last,
                            time: at(order.cash?.received_at) ?? last.time,
                        },
                    ],
                    { key: 'none' },
                    [],
                ];
        }
    })();
    const step =
        (state: TimelineEvent['state']) =>
        ({ key, time }: Step): TimelineEvent => ({
            title: t(`delivery:timeline.${key}`),
            time,
            state,
        });

    return [
        ...done.map(step('done')),
        ...(current.key === 'none' ? [] : [step('current')(current)]),
        ...upcoming.map(step('upcoming')),
    ];
}
