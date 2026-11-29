// @vitest-environment jsdom
import { BankIcon } from '@hugeicons/core-free-icons';
import { act, cleanup, fireEvent, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import {
    afterEach,
    beforeEach,
    describe,
    expect,
    it,
    vi,
} from 'vite-plus/test';

import { FilterBar } from '@/components/filter-bar';
import { renderWithProviders } from '@/test/render-with-providers';

const get = vi.fn();

vi.mock('@inertiajs/react', () => ({
    router: { get: (...args: unknown[]) => get(...args) },
}));

const filters = [
    {
        key: 'branch',
        label: 'Branch',
        icon: BankIcon,
        allLabel: 'All',
        options: [
            { value: 'gurji', label: 'Gurji' },
            { value: 'dahra', label: 'Dahra' },
        ],
    },
];

const visit = {
    only: ['orders'],
    preserveState: true,
    preserveScroll: true,
    replace: true,
};

describe('FilterBar', () => {
    beforeEach(() => get.mockReset());
    afterEach(() => {
        cleanup();
        vi.useRealTimers();
    });

    it('puts the search in the URL 300 ms after typing stops and resets the page', () => {
        vi.useFakeTimers();
        renderWithProviders(
            <FilterBar
                url="/merchant/orders"
                query={{ page: '3', branch: 'gurji' }}
                only={['orders']}
                searchPlaceholder="Search orders"
                filters={filters}
            />,
        );

        fireEvent.change(screen.getByLabelText('Search orders'), {
            target: { value: 'TS-10' },
        });
        act(() => {
            vi.advanceTimersByTime(299);
        });
        expect(get).not.toHaveBeenCalled();

        act(() => {
            vi.advanceTimersByTime(1);
        });
        expect(get).toHaveBeenCalledWith(
            '/merchant/orders',
            { branch: 'gurji', search: 'TS-10' },
            visit,
        );
    });

    it('clears a filter chip and keeps the other filters', async () => {
        renderWithProviders(
            <FilterBar
                url="/merchant/orders"
                query={{ branch: 'gurji', status: 'new' }}
                only={['orders']}
                searchPlaceholder="Search orders"
                filters={filters}
            />,
        );

        expect(screen.getByText('Gurji')).toBeTruthy();
        await userEvent.click(
            screen.getByRole('button', { name: 'Remove the Branch filter' }),
        );

        expect(get).toHaveBeenCalledWith(
            '/merchant/orders',
            { status: 'new' },
            visit,
        );
    });

    it('chooses a filter value from the chip menu', async () => {
        renderWithProviders(
            <FilterBar
                url="/merchant/orders"
                query={{}}
                only={['orders']}
                searchPlaceholder="Search orders"
                filters={filters}
            />,
        );

        await userEvent.click(screen.getByRole('button', { name: /Branch/ }));
        await userEvent.click(
            await screen.findByRole('menuitemradio', { name: 'Dahra' }),
        );

        expect(get).toHaveBeenCalledWith(
            '/merchant/orders',
            { branch: 'dahra' },
            visit,
        );
    });

    it('adds a filter from the «+» chip and shows it as a chip', async () => {
        const user = userEvent.setup();
        renderWithProviders(
            <FilterBar
                url="/merchant/orders"
                query={{}}
                only={['orders']}
                searchPlaceholder="Search orders"
                moreFilters={[
                    { ...filters[0], key: 'method', label: 'Method' },
                ]}
            />,
        );

        expect(screen.queryByRole('button', { name: /Method/ })).toBeNull();
        await user.click(screen.getByRole('button', { name: 'Add a filter' }));
        await user.click(
            await screen.findByRole('menuitem', { name: 'Method' }),
        );

        expect(screen.getByRole('button', { name: /Method/ })).toBeTruthy();
        expect(
            screen.queryByRole('button', { name: 'Add a filter' }),
        ).toBeNull();
        expect(get).not.toHaveBeenCalled();
    });

    it('shows an added filter that already has a value, and clears the period chip', async () => {
        const user = userEvent.setup();
        renderWithProviders(
            <FilterBar
                url="/merchant/orders"
                query={{
                    method: 'gurji',
                    from: '2026-11-01',
                    to: '2026-11-30',
                }}
                only={['orders']}
                searchPlaceholder="Search orders"
                moreFilters={[
                    { ...filters[0], key: 'method', label: 'Method' },
                ]}
                period={{ label: 'Period', allLabel: 'All' }}
            />,
        );

        expect(screen.getByRole('button', { name: /^Method/ })).toBeTruthy();
        expect(
            screen.getByRole('button', { name: /^Period/ }).textContent,
        ).toBe('PeriodNovember');
        await user.click(
            screen.getByRole('button', { name: 'Remove the Period filter' }),
        );

        expect(get).toHaveBeenCalledWith(
            '/merchant/orders',
            { method: 'gurji' },
            visit,
        );
    });
});
