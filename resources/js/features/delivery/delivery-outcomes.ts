import {
    AlertCircleIcon,
    Calendar03Icon,
    CheckmarkCircle02Icon,
    Message01Icon,
    PackageIcon,
} from '@hugeicons/core-free-icons';
import type { TFunction } from 'i18next';

import type { ResultTone } from '@/components/result-panel';
import type { SummaryEntry } from '@/components/summary-list';
import type { IconProps } from '@/components/ui/icon';
import { formatDate, formatMoney, formatNumber } from '@/lib/format';

import { driverFirstName } from './delivery-text';
import type { DeliveryResult } from './types';

export type Outcome = {
    title: string;
    icon: IconProps['icon'];
    tone: ResultTone;
    heading: string;
    description: string;
    entries: SummaryEntry[];
};

/**
 * What each step's result window says (MW-4.1 «تم التعيين» 4160:67142, «تعذّر إرسال الرسالة للسائق» 4160:67393, «تم
 * التسليم» 4159:62415; MW-4.2 «تمت إعادة الجدولة» 4159:63583, «تعذّر التوصيل مرتين» 4159:63833; MW-4.3 «تم استلام
 * الكاش» 4159:65068, «فرق في الكاش» 4159:65318).
 */
export function outcome(
    t: TFunction,
    result: DeliveryResult,
    locale: string,
): Outcome {
    const driver = driverFirstName(result.driver);
    const order = {
        id: 'order',
        label: t('results.rows.order'),
        value: result.order?.reference ?? '',
    };
    const money = (value: number | null | undefined) =>
        formatMoney(value ?? 0, locale);
    const base = {
        title: t(`results.${result.kind}.title`),
        heading: t(`results.${result.kind}.heading`, { driver }),
        entries: [order],
    };

    switch (result.kind) {
        case 'assigned': {
            const failed = result.sms_status === 'failed';
            const key = failed ? 'sms_failed' : 'assigned';
            const status = result.sms_status ?? 'pending';

            return {
                title: t(`results.${key}.title`),
                heading: t(`results.${key}.heading`, { driver }),
                icon: failed ? Message01Icon : CheckmarkCircle02Icon,
                tone: failed ? 'warning' : 'success',
                description: t(`results.${key}.description`, { driver }),
                entries: [
                    order,
                    {
                        id: 'driver',
                        label: t('results.rows.driver'),
                        value: `${result.driver?.short_name ?? ''} · ${result.driver?.phone_masked ?? ''}`,
                    },
                    {
                        id: 'sms',
                        label: t('results.rows.sms'),
                        value: t(`results.sms.${status}`),
                        tone: failed ? 'danger' : undefined,
                        emphasis: status === 'sent',
                    },
                ],
            };
        }
        case 'delivered': {
            const cash = result.cash_amount != null;

            return {
                ...base,
                heading: t('results.delivered.heading', {
                    driver,
                    customer: (result.customer ?? '').split(' ')[0],
                }),
                icon: CheckmarkCircle02Icon,
                tone: 'success',
                description: t(
                    cash
                        ? 'results.delivered.description_cash'
                        : 'results.delivered.description',
                ),
                entries: [
                    order,
                    {
                        id: 'driver',
                        label: t('results.rows.driver'),
                        value: result.driver?.short_name ?? '',
                    },
                    ...(cash
                        ? [
                              {
                                  id: 'next',
                                  label: t('results.rows.next'),
                                  value: t('results.delivered.next', {
                                      amount: money(result.cash_amount),
                                  }),
                                  emphasis: true,
                              },
                          ]
                        : []),
                ],
            };
        }
        case 'rescheduled':
            return {
                ...base,
                icon: Calendar03Icon,
                tone: 'info',
                description: t(
                    result.scheduled_for == null
                        ? 'results.rescheduled.description_customer'
                        : 'results.rescheduled.description_slot',
                    {
                        when:
                            result.scheduled_for == null
                                ? ''
                                : formatDate(result.scheduled_for, locale, {
                                      weekday: 'long',
                                      hour: 'numeric',
                                      minute: '2-digit',
                                  }),
                    },
                ),
                entries: [
                    order,
                    {
                        id: 'attempt',
                        label: t('results.rows.attempt'),
                        value: t('results.rescheduled.attempt', {
                            attempt: formatNumber(
                                result.attempt_no ?? 2,
                                locale,
                            ),
                        }),
                    },
                    ...(result.reason === undefined
                        ? []
                        : [
                              {
                                  id: 'reason',
                                  label: t('results.rows.reason'),
                                  value: t(`reasons.${result.reason}`),
                                  emphasis: true,
                              },
                          ]),
                ],
            };
        case 'returned_after_two':
            return {
                ...base,
                icon: PackageIcon,
                tone: 'warning',
                description: t('results.returned_after_two.description', {
                    branch: result.branch ?? '',
                }),
                entries: [
                    order,
                    {
                        id: 'where',
                        label: t('results.rows.where'),
                        value: result.branch ?? '',
                    },
                    {
                        id: 'until',
                        label: t('results.rows.until'),
                        value:
                            result.pickup_by == null
                                ? ''
                                : formatDate(result.pickup_by, locale, {
                                      day: 'numeric',
                                      month: 'long',
                                  }),
                        emphasis: true,
                    },
                ],
            };
        case 'cash_received':
            return {
                ...base,
                heading: t('results.cash_received.heading', {
                    amount: money(result.received_amount),
                }),
                icon: CheckmarkCircle02Icon,
                tone: 'success',
                description: t('results.cash_received.description', { driver }),
                entries: [
                    order,
                    {
                        id: 'amount',
                        label: t('results.rows.amount'),
                        value: money(result.received_amount),
                    },
                    {
                        id: 'state',
                        label: t('results.rows.state'),
                        value: t('results.cash_received.complete'),
                        emphasis: true,
                    },
                ],
            };
        default: {
            const short = (result.cash_shortfall ?? 0) > 0;
            const difference = short
                ? (result.cash_shortfall ?? 0)
                : (result.cash_surplus ?? 0);

            return {
                ...base,
                heading: t(
                    short
                        ? 'results.cash_discrepancy.short'
                        : 'results.cash_discrepancy.over',
                    { amount: money(difference) },
                ),
                icon: AlertCircleIcon,
                tone: 'danger',
                description: t('results.cash_discrepancy.description', {
                    driver,
                }),
                entries: [
                    {
                        id: 'due',
                        label: t('results.rows.due'),
                        value: money(result.expected_amount),
                    },
                    {
                        id: 'received',
                        label: t('results.rows.received'),
                        value: money(result.received_amount),
                    },
                    {
                        id: 'difference',
                        label: t('results.rows.difference'),
                        value: money(difference),
                        emphasis: true,
                    },
                ],
            };
        }
    }
}
