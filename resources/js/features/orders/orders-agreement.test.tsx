// @vitest-environment jsdom
import { cleanup, render, screen } from '@testing-library/react';
import { I18nextProvider } from 'react-i18next';
import { afterEach, describe, expect, it, vi } from 'vite-plus/test';

import { createI18n } from '@/lib/i18n';
import { renderWithProviders } from '@/test/render-with-providers';

import ar from '../../../../lang/frontend/ar/orders.json';
import en from '../../../../lang/frontend/en/orders.json';
import { bulkResultToast } from './bulk-result';
import { deadlineText } from './order-deadline';
import { holdContent } from './order-holds';
import { outcome } from './order-outcomes';
import { OrderStatusBadge } from './order-status-badge';
import { PrepareActions } from './prepare-actions';
import type { OrderDetails, OrderRow } from './types';

vi.mock('@inertiajs/react', () => ({
    Form: ({ children }: { children: (s: object) => React.ReactNode }) => (
        <form>{children({ processing: false })}</form>
    ),
}));

afterEach(cleanup);

const t = createI18n('ar', { orders: ar }).getFixedT('ar', 'orders');
const NOW = Date.parse('2026-11-30T10:07:00Z');

const row = (changes: Partial<OrderRow>): OrderRow =>
    ({
        status: 'new',
        held_from: null,
        deadline_paused: false,
        respond_by: '2026-11-30T10:47:00Z',
        closed_at: null,
        delivered_at: null,
        ready_at: null,
        accepted_at: null,
        rejection_reason: null,
        customer_gender: null,
        ...changes,
    }) as OrderRow;

describe('Arabic agreement and counted nouns (MW3 QA M5, M8, m11)', () => {
    it('counts minutes and agrees with the customer', () => {
        expect(deadlineText(t, row({}), NOW, 'ar')).toBe('يتبقى 40 دقيقة');
        expect(
            deadlineText(
                t,
                row({ status: 'ready', ready_at: '2026-11-30T10:00:00Z' }),
                NOW,
                'ar',
            ),
        ).toBe('جاهز منذ 7 دقائق');
        const cancelled = {
            status: 'cancelled_by_customer' as const,
            closed_at: '2026-11-30T09:00:00Z',
        };
        expect(
            deadlineText(
                t,
                row({ ...cancelled, customer_gender: 'female' }),
                NOW,
                'ar',
            ),
        ).toBe('ألغته قبل التجهيز');
        expect(deadlineText(t, row(cancelled), NOW, 'ar')).toBe(
            'ألغاه قبل التجهيز',
        );
    });

    it('names a customer who cancelled in the feminine', () => {
        const order = {
            ...row({
                status: 'cancelled_by_customer',
                customer_gender: 'female',
                closed_at: '2026-11-30T09:05:00Z',
            }),
            customer_first_name: 'رحاب',
            reference: 'TS-10517',
            items: [],
        } as unknown as OrderDetails;
        const content = outcome(t, 'cancelled', order, 'ar', 24);

        expect(content.heading).toBe('ألغت رحاب الطلب');
        expect(content.description).toContain('فأعدنا لها المتاح');
    });

    it('says who cancelled on the status badge, in the feminine for a woman (NEW-5)', () => {
        const cancelled = (gender: OrderRow['customer_gender']) =>
            row({ status: 'cancelled_by_customer', customer_gender: gender });
        const badge = (gender: OrderRow['customer_gender']) => {
            cleanup();
            render(
                <I18nextProvider i18n={createI18n('ar', { orders: ar })}>
                    <OrderStatusBadge order={cancelled(gender)} />
                </I18nextProvider>,
            );

            return document.body.textContent;
        };

        expect(badge('female')).toBe('ألغته الزبونة');
        expect(badge('male')).toBe('ألغاه الزبون');
        expect(badge(null)).toBe('ألغاه الزبون');

        cleanup();
        renderWithProviders(<OrderStatusBadge order={cancelled('female')} />, {
            orders: en,
        });
        expect(document.body.textContent).toBe('Cancelled by the customer');
    });

    it('names the sold-out product by its noun and counts the pieces elsewhere', () => {
        const order = {
            ...row({ status: 'on_hold', held_from: 'new' }),
            reference: 'TS-10532',
            branch: { public_id: 'b', name: 'فرع قرجي' },
            hold: {
                reason: 'out_of_stock',
                difference_amount: null,
                sold_out_item: 'غسالة سامسونج 9 كيلو',
                sold_out: { noun: 'الغسالة', grammatical_gender: 'feminine' },
                transfer_branches: [
                    { public_id: 'd', name: 'فرع الظهرة', available: 2 },
                ],
                next_retry_at: null,
            },
        } as unknown as OrderDetails;
        const content = holdContent(t, order, 3600, 'ar', NOW);

        expect(content.heading).toBe('نفدت الغسالة في فرع قرجي');
        expect(content.description).toContain('فرع الظهرة (قطعتان)');
    });

    it('tells when the bank is asked again', () => {
        const order = {
            ...row({ status: 'on_hold', held_from: 'new' }),
            reference: 'TS-10531',
            branch: { public_id: 'b', name: 'فرع قرجي' },
            hold: {
                reason: 'bank_unreachable',
                difference_amount: null,
                sold_out_item: null,
                sold_out: null,
                transfer_branches: [],
                next_retry_at: '2026-11-30T10:10:00Z',
            },
        } as unknown as OrderDetails;
        const content = holdContent(t, order, 0, 'ar', NOW);

        expect(content.description).toContain('ونعيد المحاولة تلقائياً');
        expect(content.entries.at(-1)?.value).toBe('خلال 3 دقائق');
        expect(content.entries.at(-1)?.emphasis).toBe(true);
    });
});

describe('bulkResultToast (MW3 QA M7)', () => {
    it('is a success only when every order was accepted', () => {
        expect(
            bulkResultToast(
                t,
                {
                    kind: 'bulk_accepted',
                    accepted: ['TS-1', 'TS-2'],
                    held: [],
                    refused: [],
                },
                'ar',
            ),
        ).toEqual({ tone: 'success', title: 'قُبل طلبان' });
    });

    it('warns on a mixed outcome and names each order that did not go through', () => {
        const toast = bulkResultToast(
            t,
            {
                kind: 'bulk_accepted',
                accepted: ['TS-1'],
                held: [{ reference: 'TS-3', reason: 'out_of_stock' }],
                refused: [],
            },
            'ar',
        );

        expect(toast.tone).toBe('warning');
        expect(toast.title).toBe('قُبل طلب واحد، وطلب واحد لم يُقبل');
        expect(toast.description).toBe('TS-3 معلّق: المنتج نفد قبل القبول');
    });
});

describe('PrepareActions (MW3 QA M3)', () => {
    it('keeps «بدء التجهيز» off while the customer has to confirm the rest', () => {
        renderWithProviders(<PrepareActions order="o1" waiting />, {
            orders: en,
        });

        const button = screen.getByRole('button', { name: 'Start preparing' });
        expect(button).toHaveProperty('disabled', true);
        expect(button.getAttribute('aria-describedby')).toBeTruthy();
        expect(
            screen.getByText('Waiting for the customer to confirm the rest'),
        ).toBeTruthy();
    });

    it('starts preparing when the owner allows it', () => {
        renderWithProviders(<PrepareActions order="o1" waiting={false} />, {
            orders: en,
        });

        expect(
            screen.getByRole('button', { name: 'Start preparing' }),
        ).toHaveProperty('disabled', false);
    });
});
