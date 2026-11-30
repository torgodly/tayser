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
    type OnChangeFn,
    type RowData,
    type RowSelectionState,
} from '@tanstack/react-table';
import type { ReactNode } from 'react';
import { useTranslation } from 'react-i18next';

import { cn } from '@/lib/utils';

import { DataTableSortHeader } from '@/components/data-table-sort-header';
import { DataTableStateRows } from '@/components/data-table-state-rows';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';

/**
 * Per-column display options: `align: 'end'` for amounts and other numbers (Number/SM at the inline end); `className`
 * on the column's header and cells, e.g. a fixed width (`w-37.5`) or hiding it on narrow screens.
 */
export type DataTableColumnMeta = {
    align?: 'start' | 'end';
    className?: string;
};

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
    /** Skeleton rows while the list (re)loads. */
    loading?: boolean;
    loadingRows?: number;
    /** Shown instead of the table when there are no rows (an EmptyState preset): Global DS hides the header then (MW-3.0 4147:63259). */
    empty?: ReactNode;
    /** The selected rows, kept by the page (a bulk bar over the table); uncontrolled when omitted. */
    rowSelection?: RowSelectionState;
    onRowSelectionChange?: OnChangeFn<RowSelectionState>;
    /** Fixed layout: the columns keep their widths (`meta.className`) whatever the rows hold (MW-3.0). */
    fixed?: boolean;
};

/** Global DS Data Table (2108:381): header h52 on Surface with 14/22 Text/Secondary labels and Border/Subtle column dividers (2108:412), cells h64, checkbox column 56 (2108:426, 2110:619). */
const headDensity =
    'h-13 border-e border-border-subtle text-sm text-foreground-secondary last:border-e-0 [&:has([role=checkbox])]:w-14';
const cellDensity = 'h-16 [&:has([role=checkbox])]:w-14';

/** A sortable, selectable table (TanStack Table v9) on the kit Table primitive at the Global DS density; use the plain Table for fixed server-paginated lists. */
export function DataTable<TData extends RowData>({
    data,
    columns,
    getRowId,
    getRowLabel = getRowId,
    selectable = false,
    caption,
    loading = false,
    loadingRows = 5,
    empty,
    rowSelection,
    onRowSelectionChange,
    fixed = false,
}: DataTableProps<TData>) {
    const { t } = useTranslation('ui');
    const table = useTable({
        features: dataTableFeatures,
        columns,
        data,
        getRowId,
        enableRowSelection: selectable,
        enableSortingRemoval: true,
        ...(rowSelection === undefined
            ? {}
            : { state: { rowSelection }, onRowSelectionChange }),
    });

    if (!loading && empty !== undefined && data.length === 0) {
        return <div data-slot="data-table-empty">{empty}</div>;
    }

    return (
        <Table aria-label={caption} className={cn(fixed && 'table-fixed')}>
            <TableHeader className="bg-surface [&_th]:font-medium [&_th]:text-foreground-secondary">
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
                                    header.column.columnDef.meta?.className,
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
                {loading && (
                    <DataTableStateRows
                        columns={columns.length + (selectable ? 1 : 0)}
                        loading
                        loadingRows={loadingRows}
                        empty={null}
                    />
                )}
                {!loading &&
                    table.getRowModel().rows.map((row) => (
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
                                        cell.column.columnDef.meta?.className,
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
