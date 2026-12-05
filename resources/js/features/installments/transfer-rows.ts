import type { TFunction } from 'i18next';

import { formatNumber } from '@/lib/format';

import { dayMonth, installmentCount, monthName } from './installment-text';
import type { TransferRow, TransfersPayload, TransferStatus } from './types';

/** «الحالة» of a transfer; `expected` is the coming month's transfer before the bank prepares it. */
export type TransferState = 'expected' | TransferStatus;

export const transferTones = {
    expected: 'warning',
    scheduled: 'warning',
    paused: 'neutral',
    late: 'danger',
    failed: 'danger',
    sent: 'info',
    received: 'success',
} as const satisfies Record<TransferState, string>;

/** A row of the transfers table: a monthly transfer, or the forecast of the coming one at the top of the first page. */
export type TransferView = {
    id: string;
    /** The day the transfer is due; its month names it («تحويل ديسمبر»). */
    due_on: string | null;
    amount: number;
    count: number;
    state: TransferState;
    transfer: TransferRow | null;
};

/** The page's rows: the forecast first (only before the bank prepares the month's transfer), then the transfers. */
export function transferViews(payload: TransfersPayload): TransferView[] {
    const next = payload.summary.next_transfer;
    const firstPage = payload.transfers.meta.current_page === 1;
    const forecast: TransferView[] =
        firstPage && next.status === null && next.installment_count > 0
            ? [
                  {
                      id: 'forecast',
                      due_on: next.expected_on,
                      amount: next.amount,
                      count: next.installment_count,
                      state: 'expected',
                      transfer: null,
                  },
              ]
            : [];

    return [
        ...forecast,
        ...payload.transfers.data.map((transfer) => ({
            id: transfer.public_id,
            due_on: transfer.scheduled_on,
            amount: transfer.amount,
            count: transfer.installment_count,
            state: transfer.status,
            transfer,
        })),
    ];
}

/** «تحويل ديسمبر». */
export function transferName(
    t: TFunction,
    dueOn: string | null,
    locale: string,
): string {
    return t('transfers.table.name', {
        month: dueOn === null ? '' : monthName(dueOn, locale, { year: false }),
    });
}

/** The line under the name: «متوقع · 120 قسطاً حتى الآن», «JMH-TR-31107 · 104 أقساط», «لم يصل بعد · 124 قسطاً». */
export function transferSub(
    t: TFunction,
    row: TransferView,
    locale: string,
): string {
    const count = installmentCount(t, row.count, locale);

    if (row.transfer === null) {
        return t('transfers.table.forecast_sub', { count });
    }

    return row.state === 'received' || row.state === 'sent'
        ? t('transfers.table.received_sub', {
              reference: row.transfer.bank_reference ?? row.transfer.reference,
              count,
          })
        : t('transfers.table.pending_sub', { count });
}

/** «الوصول»: when it arrived and from which bank, how late it is, or when it is expected. */
export function arrivalLines(
    t: TFunction,
    row: TransferView,
    late: TransfersPayload['late'],
    bank: string | null,
    locale: string,
): [string, string | null] {
    const transfer = row.transfer;

    if (transfer?.received_at != null) {
        return [dayMonth(transfer.received_at, locale), transfer.bank];
    }

    if (row.state === 'late') {
        const days =
            late !== null && late.scheduled_on === row.due_on ? late.days : 1;

        return [
            t('transfers.table.late_days', {
                days: t('transfers.days', {
                    count: days,
                    formatted: formatNumber(days, locale),
                }),
            }),
            t('transfers.table.followed_up'),
        ];
    }

    if (row.state === 'paused') {
        return [
            t('transfers.state.paused'),
            transfer?.paused_reason_label ?? null,
        ];
    }

    return [
        row.due_on === null
            ? t('transfers.state.expected')
            : t('transfers.table.expected_on', {
                  day: dayMonth(row.due_on, locale),
              }),
        transfer?.bank ?? bank,
    ];
}
