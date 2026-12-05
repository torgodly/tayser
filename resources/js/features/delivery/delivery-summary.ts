import type { TFunction } from 'i18next';

import type { SummaryEntry } from '@/components/summary-list';
import {
    formatMoney,
    formatNumber,
    formatRelativeDateTime,
} from '@/lib/format';

import { currentAttempt, eventAt, stageOf } from './delivery-stage';
import { deliveryAddress } from './delivery-text';
import type { DeliveryDetails } from './types';

/**
 * The panel's «Details» box (4159:61834) for where the order is: the customer (name · masked phone), the address, the
 * plan or the cash the driver collects, and the driver («لم يُعيَّن بعد» in Warning); waiting for the cash: the amount
 * due and when it was handed over (4159:64083).
 */
export function deliverySummary(
    t: TFunction,
    order: DeliveryDetails,
    locale: string,
): SummaryEntry[] {
    const stage = stageOf(order);
    const attempt = currentAttempt(order);
    const driver = attempt?.driver ?? order.cash?.driver ?? null;
    const cash = order.payment_type === 'cash';
    const customer = `${order.customer.name} · ${order.customer.phone}`;

    if (stage === 'awaiting_cash' || stage === 'done') {
        const delivered = eventAt(order, 'delivered');

        return [
            {
                id: 'customer',
                label: t('panel.summary.customer'),
                value: order.customer.name,
            },
            ...(driver === null
                ? []
                : [
                      {
                          id: 'driver',
                          label: t('panel.summary.driver'),
                          value: `${driver.short_name} · ${driver.phone_masked}`,
                      },
                  ]),
            ...(order.cash === null
                ? []
                : [
                      {
                          id: 'due',
                          label: t('panel.summary.due'),
                          value: formatMoney(
                              order.cash.expected_amount,
                              locale,
                          ),
                          emphasis: true,
                      },
                  ]),
            ...(delivered === null
                ? []
                : [
                      {
                          id: 'delivered',
                          label: t('panel.summary.delivered'),
                          value: formatRelativeDateTime(delivered, locale),
                      },
                  ]),
        ];
    }

    const entries: SummaryEntry[] = [
        { id: 'customer', label: t('panel.summary.customer'), value: customer },
    ];

    if (order.fulfilment === 'delivery') {
        entries.push({
            id: 'address',
            label: t('panel.summary.address'),
            value: deliveryAddress(order.delivery_address),
        });
    }

    if (stage === 'awaiting_driver') {
        entries.push(plan(t, order, locale), {
            id: 'driver',
            label: t('panel.summary.driver'),
            value: t('panel.summary.no_driver'),
            tone: 'warning',
        });

        return entries;
    }

    if (driver !== null && stage !== 'in_branch') {
        entries.push({
            id: 'driver',
            label: t('panel.summary.driver'),
            value: `${driver.short_name} · ${driver.phone_masked}`,
        });
    }

    if (stage === 'assigned' && attempt?.sms_status != null) {
        const failed = attempt.sms_status === 'failed';
        entries.push({
            id: 'sms',
            label: t('panel.summary.sms'),
            value: t(`panel.summary.sms_${attempt.sms_status}`),
            tone: failed ? 'danger' : undefined,
            emphasis: !failed,
        });
    }

    if (stage === 'failed' && attempt !== null) {
        entries.push(
            {
                id: 'reason',
                label: t('panel.summary.reason'),
                value: t(`reasons.${attempt.failure_reason ?? 'other'}`),
            },
            {
                id: 'attempt',
                label: t('panel.summary.attempt'),
                value: t('panel.summary.attempt_of', {
                    attempt: formatNumber(attempt.attempt_no, locale),
                }),
            },
        );

        return entries;
    }

    entries.push(
        cash
            ? {
                  id: 'collects',
                  label: t('panel.summary.collects'),
                  value: t('panel.summary.collects_value', {
                      amount: formatMoney(order.total_amount, locale),
                  }),
                  emphasis: true,
              }
            : plan(t, order, locale),
    );

    return entries;
}

function plan(
    t: TFunction,
    order: DeliveryDetails,
    locale: string,
): SummaryEntry {
    if (
        order.payment_type === 'cash' ||
        order.monthly_amount === null ||
        order.plan_months === null
    ) {
        return {
            id: 'collects',
            label: t('panel.summary.collects'),
            value: t('panel.summary.collects_value', {
                amount: formatMoney(order.total_amount, locale),
            }),
            emphasis: true,
        };
    }

    return {
        id: 'plan',
        label: t('panel.summary.plan'),
        value: t('panel.summary.plan_value', {
            months: formatNumber(order.plan_months, locale),
            amount: formatMoney(order.monthly_amount, locale),
        }),
    };
}
