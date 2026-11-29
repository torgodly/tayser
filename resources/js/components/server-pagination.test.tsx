// @vitest-environment jsdom
import { createColumnHelper } from '@tanstack/react-table';
import { cleanup, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import {
    afterEach,
    beforeEach,
    describe,
    expect,
    it,
    vi,
} from 'vite-plus/test';

import { DataTable, type DataTableFeatures } from '@/components/data-table';
import { ServerPagination } from '@/components/server-pagination';
import { renderWithProviders } from '@/test/render-with-providers';

const get = vi.fn();

vi.mock('@inertiajs/react', () => ({
    router: { get: (...args: unknown[]) => get(...args) },
}));

afterEach(cleanup);
beforeEach(() => get.mockReset());

const visit = {
    only: ['orders'],
    preserveState: true,
    preserveScroll: true,
    replace: true,
};
const meta = { current_page: 1, last_page: 12, per_page: 10, total: 118 };

describe('ServerPagination', () => {
    it('summarises the page and keeps the filters when moving on', async () => {
        renderWithProviders(
            <ServerPagination
                meta={meta}
                url="/bank/activations"
                query={{ status: 'new' }}
                only={['orders']}
                noun="requests"
            />,
        );

        expect(screen.getByText('Showing 1–10 of 118 requests')).toBeTruthy();
        expect(
            screen
                .getByRole('button', { name: 'Previous' })
                .getAttribute('aria-disabled'),
        ).toBe('true');

        await userEvent.click(screen.getByRole('button', { name: 'Next' }));
        expect(get).toHaveBeenLastCalledWith(
            '/bank/activations',
            { status: 'new', page: '2' },
            visit,
        );

        await userEvent.click(screen.getByRole('button', { name: 'Page 12' }));
        expect(get).toHaveBeenLastCalledWith(
            '/bank/activations',
            { status: 'new', page: '12' },
            visit,
        );
    });

    it('drops the page parameter for page 1 and ignores the disabled step', async () => {
        renderWithProviders(
            <ServerPagination
                meta={{ ...meta, current_page: 12 }}
                url="/x"
                query={{ page: '12' }}
                only={['orders']}
            />,
        );

        expect(
            screen
                .getByRole('button', { name: 'Page 12' })
                .getAttribute('aria-current'),
        ).toBe('page');
        await userEvent.click(screen.getByRole('button', { name: 'Page 1' }));
        expect(get).toHaveBeenLastCalledWith('/x', {}, visit);

        get.mockReset();
        await userEvent.click(screen.getByRole('button', { name: 'Next' }));
        expect(get).not.toHaveBeenCalled();
    });
});

type Row = { id: string; name: string };
const helper = createColumnHelper<DataTableFeatures, Row>();
const columns = helper.columns([helper.accessor('name', { header: 'Name' })]);

describe('DataTable states', () => {
    it('shows busy skeleton rows while loading', () => {
        renderWithProviders(
            <DataTable
                data={[{ id: 'a', name: 'Salem' }]}
                columns={columns}
                getRowId={(row) => row.id}
                loading
                loadingRows={3}
            />,
        );

        expect(screen.queryByText('Salem')).toBeNull();
        expect(
            screen
                .getAllByRole('row')
                .filter((row) => row.getAttribute('aria-busy') === 'true'),
        ).toHaveLength(3);
    });

    it('shows the empty state in one full-width row', () => {
        renderWithProviders(
            <DataTable
                data={[]}
                columns={columns}
                getRowId={(row) => row.id}
                selectable
                empty={<p>No orders yet</p>}
            />,
        );

        const cell = screen.getByText('No orders yet').closest('td');
        expect(cell?.getAttribute('colspan')).toBe('2');
    });
});
