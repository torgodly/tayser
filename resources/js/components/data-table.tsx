import {
    createSortedRowModel,
    metaHelper,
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

import { cn } from '@/lib/utils';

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

/** Per-column display options: `align: 'end'` for amounts and other numbers (Number/SM at the inline end). */
export type DataTableColumnMeta = { align?: 'start' | 'end' };

/** The table features every DataTable registers: client sorting, row selection and the column meta above. */
export const dataTableFeatures = tableFeatures({
    columnMeta: metaHelper<DataTableColumnMeta>(),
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
    /** Names each row's checkbox ("تحديد الطلب TS-10482"); defaults to the row id. */
    getRowLabel?: (row: TData) => string;
    selectable?: boolean;
    caption?: string;
};

/** Global DS Data Table density (2108:381): header h52, cells h64. */
const headDensity = 'h-13';
const cellDensity = 'h-16';

/** A sortable, selectable table (TanStack Table v9) on the kit Table primitive at the Global DS density; use the plain Table for fixed server-paginated lists. */
export function DataTable<TData extends RowData>({
    data,
    columns,
    getRowId,
    getRowLabel = getRowId,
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
                            <TableHead className={headDensity}>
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
                                className={cn(
                                    headDensity,
                                    header.column.columnDef.meta?.align ===
                                        'end' && 'text-end',
                                )}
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
                            <TableCell className={cellDensity}>
                                <Checkbox
                                    aria-label={t('table.select_row', {
                                        name: getRowLabel(row.original),
                                    })}
                                    checked={row.getIsSelected()}
                                    onCheckedChange={(checked) =>
                                        row.toggleSelected(checked)
                                    }
                                />
                            </TableCell>
                        )}
                        {row.getAllCells().map((cell) => (
                            <TableCell
                                key={cell.id}
                                className={cn(
                                    cellDensity,
                                    cell.column.columnDef.meta?.align ===
                                        'end' &&
                                        'text-end font-medium tabular-nums',
                                )}
                            >
                                <table.FlexRender cell={cell} />
                            </TableCell>
                        ))}
                    </TableRow>
                ))}
            </TableBody>
        </Table>
    );
}
