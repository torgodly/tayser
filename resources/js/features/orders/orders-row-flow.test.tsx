// @vitest-environment jsdom
import { act, cleanup, screen, waitFor } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { useEffect, useState, type ReactNode } from 'react';
import { afterEach, describe, expect, it, vi } from 'vite-plus/test';

import { renderWithProviders } from '@/test/render-with-providers';

import orders from '../../../../lang/frontend/en/orders.json';
import { BulkAcceptDialog } from './bulk-accept-dialog';
import { OrdersBulkBar } from './orders-bulk-bar';
import { OrdersScreen } from './orders-screen';
import { OrdersTable } from './orders-table';
import type { OrderDetails, OrderRow, OrdersPageProps } from './types';

type Visit = { only: string[]; async?: boolean };
type Handler = (event: { detail: { visit: Visit } }) => void;

const mocks = vi.hoisted(() => ({
    handlers: {} as Record<string, Handler[]>,
    visits: [] as Record<string, string>[],
    navigate: null as ((query: Record<string, string>) => void) | null,
}));

vi.mock('@inertiajs/react', () => ({
    router: {
        get: (
            _url: string,
            query: Record<string, string>,
            options: { onFinish?: () => void },
        ) => {
            mocks.visits.push(query);
            mocks.navigate?.(query);
            options.onFinish?.();
        },
        on: (name: string, handler: Handler) => {
            mocks.handlers[name] = [...(mocks.handlers[name] ?? []), handler];

            return () => {
                mocks.handlers[name] = (mocks.handlers[name] ?? []).filter(
                    (other) => other !== handler,
                );
            };
        },
        reload: vi.fn(),
    },
    usePage: () => ({ url: '/merchant/orders?status=new', flash: {} }),
    usePoll: () => ({ start: vi.fn(), stop: vi.fn() }),
    Head: () => null,
    Link: ({ children }: { children: ReactNode }) => <a href="/">{children}</a>,
    Form: ({ children }: { children: (s: object) => ReactNode }) => (
        <form>{children({ processing: false, errors: {} })}</form>
    ),
}));

afterEach(() => {
    cleanup();
    mocks.visits = [];
    mocks.navigate = null;
    mocks.handlers = {};
});

const HOUR = 3_600_000;

/** A new order at Qarji with `hours` left to answer (negative: the deadline has passed). */
const row = (id: string, hours: number): OrderRow =>
    ({
        public_id: id,
        reference: `TS-${id}`,
        status: 'new',
        payment_type: 'installment',
        total_amount: 471600,
        branch: { public_id: 'b1', name: 'Qarji' },
        customer: { public_id: 'c1', name: 'Salem W.', phone: '091 5678' },
        customer_first_name: 'Salem',
        customer_gender: 'male',
        respond_by: new Date(Date.now() + hours * HOUR).toISOString(),
        created_at: new Date(Date.now() - HOUR).toISOString(),
        plan_months: 12,
        monthly_amount: 39300,
        fulfilment: 'pickup',
        items: [`Galaxy ${id}`],
        split: false,
        held_from: null,
        deadline_paused: false,
        closed_at: null,
        delivered_at: null,
        ready_at: null,
        accepted_at: null,
    }) as OrderRow;

const page = (
    status: OrdersPageProps['filters']['status'],
    rows: OrderRow[],
): OrdersPageProps =>
    ({
        can: { respond: true, handover: true, acceptance_settings: false },
        filters: { status, recent: null },
        branch: {
            name: 'Qarji',
            acceptance_mode: 'manual',
            response_hours: 24,
        },
        branches: [],
        orders: {
            data: rows,
            meta: { current_page: 1, last_page: 1, per_page: 10, total: 6 },
        },
        order: null,
    }) as unknown as OrdersPageProps;

const emit = (name: string) =>
    act(() =>
        (mocks.handlers[name] ?? []).forEach((handler) =>
            handler({ detail: { visit: { only: ['orders', 'counts'] } } }),
        ),
    );

describe('The count above the table (MW3 QA m12)', () => {
    it('never shows the previous tab while the next one loads', () => {
        renderWithProviders(
            <OrdersTable
                page={page('preparing', [row('1', 3)])}
                onAction={vi.fn()}
            />,
            { orders },
        );
        expect(screen.getByText('6 preparing')).toBeTruthy();

        emit('start');
        expect(screen.queryByText('6 preparing')).toBeNull();
        expect(document.querySelector('[data-slot=skeleton]')).not.toBeNull();

        emit('finish');
        expect(screen.getByText('6 preparing')).toBeTruthy();
    });
});

describe('Bulk acceptance (MW3 QA NEW-3, NEW-4)', () => {
    it('leaves orders past their deadline out of the list and the count', async () => {
        renderWithProviders(
            <OrdersBulkBar
                selected={[row('1', 3), row('2', -1), row('3', 5)]}
                canRespond
                onClear={vi.fn()}
            />,
            { orders },
        );
        await userEvent.click(
            screen.getByRole('button', { name: /Accept selected/ }),
        );

        const dialog = await screen.findByRole('dialog');
        expect(dialog.textContent).toContain('TS-1');
        expect(dialog.textContent).toContain('TS-3');
        expect(dialog.textContent).not.toContain('TS-2');
        expect(
            screen.getByRole('button', { name: 'Accept 2 orders' }),
        ).toBeTruthy();
    });

    it('offers no acceptance when every selected order is past its deadline', () => {
        renderWithProviders(
            <OrdersBulkBar
                selected={[row('2', -1)]}
                canRespond
                onClear={vi.fn()}
            />,
            { orders },
        );

        expect(
            screen.queryByRole('button', { name: /Accept selected/ }),
        ).toBeNull();
    });

    it('opens its confirmation with focus on the heading', async () => {
        renderWithProviders(
            <BulkAcceptDialog
                orders={[row('1', 3)]}
                onAccepted={vi.fn()}
                onClose={vi.fn()}
            />,
            { orders },
        );

        const heading = await screen.findByRole('heading', {
            name: orders.bulk_confirm.title,
        });
        await waitFor(() => expect(document.activeElement).toBe(heading));
    });
});

const details = (order: OrderRow): OrderDetails =>
    ({
        ...order,
        items: [
            {
                public_id: 'i1',
                name: 'Galaxy A55',
                status: 'pending',
                available: 6,
                quantity: 1,
                options: null,
                line_amount: 471600,
                monthly_amount: 39300,
                merchant_unit_amount: null,
                rejection_reason: null,
                category: null,
                image: null,
                is_bundle: false,
                components: [],
            },
        ],
        delivery_address: null,
        customer_decision_by: null,
        hold: null,
    }) as unknown as OrderDetails;

/** The page as the server answers each visit: the order loads with `?order=`, and goes with its removal. */
function Screen({ initial }: { initial: OrdersPageProps }) {
    const [current, setCurrent] = useState(initial);
    const order = initial.orders.data[0];

    useEffect(() => {
        mocks.navigate = (query) =>
            setCurrent({
                ...initial,
                order:
                    query.order === undefined || order === undefined
                        ? null
                        : details(order),
            });
    }, [initial, order]);

    return <OrdersScreen page={current} onHandover={vi.fn()} />;
}

describe('A decision from the row menu (MW3 QA NEW-2)', () => {
    it('opens only its window, focused on the heading, and Escape returns to the ⋯ trigger', async () => {
        renderWithProviders(<Screen initial={page('new', [row('7', 3)])} />, {
            orders,
        });
        const trigger = screen.getByRole('button', {
            name: 'Actions for TS-7',
        });

        await userEvent.click(trigger);
        await userEvent.click(
            await screen.findByRole('menuitem', { name: 'Accept order' }),
        );

        const heading = await screen.findByRole('heading', {
            name: orders.accept.title,
        });
        expect(screen.getAllByRole('dialog')).toHaveLength(1);
        await waitFor(() => expect(document.activeElement).toBe(heading));

        await userEvent.keyboard('{Escape}');

        await waitFor(() => expect(screen.queryByRole('dialog')).toBeNull());
        expect(mocks.visits.at(-1)?.order).toBeUndefined();
        // The list re-renders after the visit: the row's trigger as it is now.
        await waitFor(() =>
            expect(document.activeElement).toBe(
                screen.getByRole('button', { name: 'Actions for TS-7' }),
            ),
        );
    });
});
