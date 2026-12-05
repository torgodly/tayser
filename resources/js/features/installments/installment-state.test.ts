import { describe, expect, it } from 'vite-plus/test';

import { createI18n } from '@/lib/i18n';

import installments from '../../../../lang/frontend/en/installments.json';
import { detailLines, installmentState } from './installment-state';
import { nextMonth } from './installment-text';
import { arrivalLines, transferSub, transferViews } from './transfer-rows';
import type { InstallmentRow, TransfersPayload } from './types';

const t = createI18n('en', { installments }).getFixedT('en', 'installments');

const row = (overrides: Partial<InstallmentRow>): InstallmentRow => ({
    public_id: 'i1',
    reference: 'INS-10482-01',
    sequence: 1,
    of: 12,
    order_reference: 'TS-10482',
    plan: 'p1',
    customer: 'Salem W.',
    due_month: '2026-11',
    amount: 375_000,
    status: 'retrying',
    status_label: 'Retrying',
    method: null,
    moved_from: false,
    deducted_at: null,
    deduct_on: '2026-11-25',
    retry_on: '2026-11-28',
    moved_to: null,
    phone: '091 ••• 5678',
    product: 'Galaxy A55',
    salary_moved: false,
    plan_last_month: '2027-10',
    attempts: [],
    ...overrides,
});

describe('installment state', () => {
    it('reads collected first, then a moved salary, then the failure or the move', () => {
        expect(installmentState(row({ status: 'transferred' }), true)).toBe(
            'collected',
        );
        expect(installmentState(row({}), true)).toBe('salary_moved');
        expect(installmentState(row({ status: 'failed' }), false)).toBe(
            'failed',
        );
        expect(installmentState(row({ status: 'moved_to_end' }), false)).toBe(
            'moved',
        );
        expect(
            installmentState(
                row({ status: 'pending_bank_confirmation' }),
                false,
            ),
        ).toBe('awaiting');
        expect(installmentState(row({ status: 'scheduled' }), false)).toBe(
            'expected',
        );
    });

    it('details a failure by its second attempt and a move by where it went', () => {
        expect(detailLines(t, row({}), 'failed', 'en')).toEqual([
            'November 28',
            'Second attempt',
        ]);
        expect(
            detailLines(
                t,
                row({
                    status: 'moved_to_end',
                    moved_to: { sequence: 13, due_month: '2027-11' },
                }),
                'moved',
                'en',
            ),
        ).toEqual(['Installment 13', 'November 2027']);
    });

    it('moves a twice-failed installment to the month after the plan', () => {
        expect(nextMonth('2027-10')).toBe('2027-11');
        expect(nextMonth('2027-12')).toBe('2028-01');
    });
});

const payload = (overrides: Partial<TransfersPayload>): TransfersPayload => ({
    account: { bank: 'Jumhouria', last4: '5678' },
    summary: {
        monthly_average: 0,
        last_transfer: null,
        this_year: 0,
        next_transfer: {
            amount: 44_865_000,
            installment_count: 120,
            expected_on: '2026-12-01',
            status: null,
            paused_reason: null,
        },
    },
    late: null,
    transfers: {
        data: [],
        meta: { current_page: 1, last_page: 1, per_page: 10, total: 0 },
    },
    ...overrides,
});

describe('transfer rows', () => {
    it('puts the coming month first while the bank has not prepared it', () => {
        const [forecast] = transferViews(payload({}));

        expect(forecast?.state).toBe('expected');
        expect(forecast && transferSub(t, forecast, 'en')).toBe(
            'Expected · 120 installments so far',
        );
        expect(
            forecast && arrivalLines(t, forecast, null, 'Jumhouria', 'en'),
        ).toEqual(['Expected December 1', 'Jumhouria']);
    });

    it('says how late a late transfer is', () => {
        const late = {
            public_id: 't1',
            reference: 'TR-0003',
            month: '2026-11',
            scheduled_on: '2026-12-01',
            bank: 'Jumhouria',
            amount: 46_320_000,
            installment_count: 124,
            status: 'late' as const,
            status_label: 'Late',
            paused_reason: null,
            paused_reason_label: null,
            bank_reference: null,
            received_at: null,
        };
        const page = payload({
            late: { scheduled_on: '2026-12-01', days: 2, bank: 'Jumhouria' },
            transfers: {
                data: [late],
                meta: { current_page: 1, last_page: 1, per_page: 10, total: 1 },
            },
        });
        page.summary.next_transfer.status = 'late';
        const views = transferViews(page);

        expect(views).toHaveLength(1);
        expect(
            views[0] && arrivalLines(t, views[0], page.late, null, 'en'),
        ).toEqual(['2 days late', 'We followed up with the bank']);
    });
});
