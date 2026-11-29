// @vitest-environment jsdom
import { cleanup, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, describe, expect, it, vi } from 'vite-plus/test';

import { renderWithProviders } from '@/test/render-with-providers';

import orders from '../../../../lang/frontend/en/orders.json';
import { OrderKpis } from './order-kpis';
import { OrderPanelActions } from './order-panel-actions';
import { activeStep } from './order-step-dialog';
import type { OrderDetails } from './types';

afterEach(cleanup);

const counts = {
    needs_action: 5,
    new: 3,
    preparing: 2,
    ready: 1,
    delivered_this_month: 46,
    due_soon: 1,
    refreshed_at: '2026-11-29T07:00:00Z',
};

describe('OrderKpis', () => {
    it('reads in Figma order, marks the tab and toggles it back to every order', async () => {
        const onTab = vi.fn();
        renderWithProviders(
            <OrderKpis counts={counts} tab="new" onTab={onTab} />,
            { orders },
        );

        const cards = screen.getAllByRole('button');
        expect(cards.map((card) => card.textContent?.split(/\d/)[0])).toEqual([
            'New',
            'Delivered',
            'Preparing',
            'Ready',
        ]);
        expect(cards[0]?.getAttribute('aria-pressed')).toBe('true');

        await userEvent.click(screen.getByRole('button', { name: /New/ }));
        await userEvent.click(screen.getByRole('button', { name: /Ready/ }));

        expect(onTab).toHaveBeenNthCalledWith(1, null);
        expect(onTab).toHaveBeenNthCalledWith(2, 'ready');
    });
});

describe('OrderPanelActions', () => {
    it('offers the decisions while the deadline runs, and turns them off once it passed', async () => {
        const onStep = vi.fn();
        const props = {
            stage: 'decide' as const,
            cash: false,
            single: false,
            canRespond: true,
            canHandOver: true,
            onStep,
        };
        renderWithProviders(
            <OrderPanelActions {...props} deadlinePassed={false} />,
            { orders },
        );

        await userEvent.click(
            screen.getByRole('button', { name: 'Reject or partly reject' }),
        );
        expect(onStep).toHaveBeenCalledWith('reasons');

        cleanup();
        renderWithProviders(<OrderPanelActions {...props} deadlinePassed />, {
            orders,
        });
        expect(
            screen.getByRole('button', { name: 'Accept order' }),
        ).toHaveProperty('disabled', true);
        expect(screen.getByRole('alert').textContent).toContain('deadline');
    });

    it('lets sellers read a new order without deciding', () => {
        renderWithProviders(
            <OrderPanelActions
                stage="decide"
                cash={false}
                single
                canRespond={false}
                canHandOver
                deadlinePassed={false}
                onStep={vi.fn()}
            />,
            { orders },
        );

        expect(screen.queryByRole('button')).toBeNull();
        expect(screen.getByText(orders.panel.notes.view_only)).toBeTruthy();
    });
});

describe('activeStep', () => {
    const order = { public_id: 'o1', status: 'on_hold' } as OrderDetails;

    it('drops an acceptance the order moved past, and keeps a rejection of a held order', () => {
        expect(activeStep({ name: 'accept', order: 'o1' }, order)).toBeNull();
        expect(
            activeStep(
                { name: 'reject', order: 'o1', reason: 'out_of_stock' },
                order,
            ),
        ).not.toBeNull();
        expect(
            activeStep({ name: 'reasons', order: 'other' }, order),
        ).toBeNull();
    });
});
