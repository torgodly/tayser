import {
    createSortedRowModel,
    rowSelectionFeature,
    rowSortingFeature,
    sortFn_alphanumeric,
    sortFn_basic,
    sortFn_datetime,
    sortFn_text,
    tableFeatures,
    useTable,
    type ColumnHelper,
    type RowData,
} from '@tanstack/react-table';
import { useTranslation } from 'react-i18next';

import { DataTableSortHeader } from '@/components/data-table-sort-header';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';

/** The table features every DataTable registers: client sorting and row selection. */
export const dataTableFeatures = tableFeatures({
    rowSortingFeature,
    rowSelectionFeature,
    sortedRowModel: createSortedRowModel(),
    sortFns: {
        alphanumeric: sortFn_alphanumeric,
        basic: sortFn_basic,
        datetime: sortFn_datetime,
        text: sortFn_text,
    },
});

export type DataTableFeatures = typeof dataTableFeatures;

/** Column definitions built with `createColumnHelper<DataTableFeatures, TData>().columns([...])`, kept at module scope. */
export type DataTableColumns<TData extends RowData> = ReturnType<
    ColumnHelper<DataTableFeatures, TData>['columns']
>;

type DataTableProps<TData extends RowData> = {
    data: TData[];
    columns: DataTableColumns<TData>;
    getRowId: (row: TData) => string;
    selectable?: boolean;
    caption?: string;
};

/** A sortable, selectable table (TanStack Table v9) on the kit Table primitive; use the plain Table for fixed server-paginated lists. */
export function DataTable<TData extends RowData>({
    data,
    columns,
    getRowId,
    selectable = false,
    caption,
}: DataTableProps<TData>) {
    const { t } = useTranslation('ui');
    const table = useTable({
        features: dataTableFeatures,
        columns,
        data,
        getRowId,
        enableRowSelection: selectable,
        enableSortingRemoval: true,
    });

    return (
        <Table aria-label={caption}>
            <TableHeader>
                {table.getHeaderGroups().map((group) => (
                    <TableRow key={group.id}>
                        {selectable && (
                            <TableHead>
                                <Checkbox
                                    aria-label={t('table.select_all')}
                                    checked={table.getIsAllRowsSelected()}
                                    indeterminate={table.getIsSomeRowsSelected()}
                                    onCheckedChange={(checked) =>
                                        table.toggleAllRowsSelected(checked)
                                    }
                                />
                            </TableHead>
                        )}
                        {group.headers.map((header) => (
                            <DataTableSortHeader
                                key={header.id}
                                sortable={header.column.getCanSort()}
                                sorted={header.column.getIsSorted()}
                                onSort={header.column.getToggleSortingHandler()}
                            >
                                {header.isPlaceholder ? null : (
                                    <table.FlexRender header={header} />
                                )}
                            </DataTableSortHeader>
                        ))}
                    </TableRow>
                ))}
            </TableHeader>
            <TableBody>
                {table.getRowModel().rows.map((row) => (
                    <TableRow
                        key={row.id}
                        data-state={
                            row.getIsSelected() ? 'selected' : undefined
                        }
                    >
                        {selectable && (
                            <TableCell>
                                <Checkbox
                                    aria-label={t('table.select_row')}
                                    checked={row.getIsSelected()}
                                    onCheckedChange={(checked) =>
                                        row.toggleSelected(checked)
                                    }
                                />
                            </TableCell>
                        )}
                        {row.getAllCells().map((cell) => (
                            <TableCell key={cell.id}>
                                <table.FlexRender cell={cell} />
                            </TableCell>
                        ))}
                    </TableRow>
                ))}
            </TableBody>
        </Table>
    );
}
