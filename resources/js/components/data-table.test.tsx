// @vitest-environment jsdom
import { createColumnHelper } from '@tanstack/react-table';
import { cleanup, screen, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, describe, expect, it } from 'vite-plus/test';

import { DataTable, type DataTableFeatures } from '@/components/data-table';
import { renderWithProviders } from '@/test/render-with-providers';

afterEach(cleanup);

type Row = { id: string; name: string; amount: number };

const rows: Row[] = [
    { id: 'a', name: 'Salem', amount: 300 },
    { id: 'b', name: 'Mariam', amount: 100 },
    { id: 'c', name: 'Khaled', amount: 200 },
];

const helper = createColumnHelper<DataTableFeatures, Row>();
const columns = helper.columns([
    helper.accessor('name', { header: 'Name', enableSorting: false }),
    helper.accessor('amount', { header: 'Amount', sortFn: 'basic' }),
]);
const getRowId = (row: Row) => row.id;

function names(): string[] {
    return screen
        .getAllByRole('row')
        .slice(1)
        .map(
            (row) => within(row).getAllByRole('cell').at(-2)?.textContent ?? '',
        );
}

describe('DataTable', () => {
    it('sorts a numeric column largest first, then smallest first', async () => {
        renderWithProviders(
            <DataTable
                data={rows}
                columns={columns}
                getRowId={getRowId}
                selectable
                caption="Orders"
            />,
        );
        const amountHeader = screen.getByRole('columnheader', {
            name: 'Amount',
        });

        expect(amountHeader.getAttribute('aria-sort')).toBe('none');

        await userEvent.click(within(amountHeader).getByRole('button'));
        expect(names()).toEqual(['Salem', 'Khaled', 'Mariam']);
        expect(amountHeader.getAttribute('aria-sort')).toBe('descending');

        await userEvent.click(within(amountHeader).getByRole('button'));
        expect(names()).toEqual(['Mariam', 'Khaled', 'Salem']);
        expect(amountHeader.getAttribute('aria-sort')).toBe('ascending');
    });

    it('does not offer sorting on a column that disables it', () => {
        renderWithProviders(
            <DataTable data={rows} columns={columns} getRowId={getRowId} />,
        );

        const nameHeader = screen.getByRole('columnheader', { name: 'Name' });

        expect(within(nameHeader).queryByRole('button')).toBeNull();
    });

    it('selects one row, then every row', async () => {
        renderWithProviders(
            <DataTable
                data={rows}
                columns={columns}
                getRowId={getRowId}
                selectable
                caption="Orders"
            />,
        );
        const [selectAll, firstRow] = screen.getAllByRole('checkbox');

        await userEvent.click(firstRow);
        expect(screen.getAllByRole('row')[1].getAttribute('data-state')).toBe(
            'selected',
        );
        expect(selectAll.getAttribute('aria-checked')).toBe('mixed');

        await userEvent.click(selectAll);
        expect(
            screen
                .getAllByRole('row')
                .slice(1)
                .every((row) => row.getAttribute('data-state') === 'selected'),
        ).toBe(true);
    });
});
