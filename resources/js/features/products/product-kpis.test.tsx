// @vitest-environment jsdom
import { cleanup, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, describe, expect, it, vi } from 'vite-plus/test';

import { renderWithProviders } from '@/test/render-with-providers';

import products from '../../../../lang/frontend/en/products.json';
import { ProductKpis } from './product-kpis';
import { QuantityStepper } from './quick-edit/quantity-stepper';

afterEach(cleanup);

const counts = {
    all: 214,
    drafts: 6,
    published: 198,
    archived: 12,
    cash_only: 3,
    running_low: 7,
    publishable_drafts: 2,
    price_changed_today: 1,
    refreshed_at: '2026-11-29T07:00:00Z',
};

describe('ProductKpis', () => {
    it('marks the current tab and switches tabs from the cards', async () => {
        const onTab = vi.fn();
        renderWithProviders(
            <ProductKpis counts={counts} tab="all" onTab={onTab} />,
            { products },
        );

        expect(
            screen
                .getByRole('button', { name: /All/ })
                .getAttribute('aria-pressed'),
        ).toBe('true');
        await userEvent.click(
            screen.getByRole('button', { name: /Running low/ }),
        );

        expect(onTab).toHaveBeenCalledWith('running_low');
    });

    it('shows skeletons while the counts load', () => {
        renderWithProviders(
            <ProductKpis counts={undefined} tab="all" onTab={vi.fn()} />,
            { products },
        );

        expect(screen.queryByRole('button')).toBeNull();
    });
});

describe('QuantityStepper', () => {
    it('never goes below what orders reserved', async () => {
        const onChange = vi.fn();
        renderWithProviders(
            <QuantityStepper
                value={2}
                min={2}
                label="Black"
                onChange={onChange}
            />,
            { products },
        );

        expect(
            screen
                .getByRole('button', { name: 'Decrease the quantity of Black' })
                .hasAttribute('disabled'),
        ).toBe(true);
        await userEvent.click(
            screen.getByRole('button', {
                name: 'Increase the quantity of Black',
            }),
        );

        expect(onChange).toHaveBeenCalledWith(3);
    });
});
