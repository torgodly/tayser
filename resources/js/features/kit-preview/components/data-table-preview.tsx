import { createColumnHelper } from '@tanstack/react-table';
import { useTranslation } from 'react-i18next';

import { DataTable, type DataTableFeatures } from '@/components/data-table';
import { StatusBadge } from '@/components/status-badge';
import { PreviewSection } from '@/features/kit-preview/components/preview-section';
import {
    sampleOrders,
    type SampleOrder,
} from '@/features/kit-preview/lib/sample-orders';
import { formatMoney } from '@/lib/format';

type ColumnKey = 'id' | 'customer' | 'amount' | 'status';

function ColumnTitle({ column }: { column: ColumnKey }) {
    const { t } = useTranslation('kit');

    return t(`sample.table.${column}`);
}

function CustomerName({ order }: { order: SampleOrder }) {
    const { t } = useTranslation('kit');

    return t(`sample.table.rows.${order.customerKey}`);
}

function Amount({ dirham }: { dirham: number }) {
    const { i18n } = useTranslation();

    return (
        <span className="font-medium tabular-nums">
            {formatMoney(dirham, i18n.language)}
        </span>
    );
}

const helper = createColumnHelper<DataTableFeatures, SampleOrder>();

const columns = helper.columns([
    helper.accessor('id', {
        header: () => <ColumnTitle column="id" />,
        sortFn: 'alphanumeric',
    }),
    helper.accessor('customerKey', {
        header: () => <ColumnTitle column="customer" />,
        cell: (info) => <CustomerName order={info.row.original} />,
        enableSorting: false,
    }),
    helper.accessor('amountDirham', {
        header: () => <ColumnTitle column="amount" />,
        cell: (info) => <Amount dirham={info.getValue()} />,
        sortFn: 'basic',
    }),
    helper.accessor('status', {
        header: () => <ColumnTitle column="status" />,
        cell: (info) => <StatusBadge status={info.getValue()} />,
        enableSorting: false,
    }),
]);

const getRowId = (order: SampleOrder) => order.id;

/** The DataTable (2108:381): click the sortable headers; select rows with the checkboxes. */
export function DataTablePreview() {
    const { t } = useTranslation('kit');

    return (
        <PreviewSection
            id="data-table"
            title={t('sections.data_table')}
            figmaNode="2108:381"
        >
            <div className="overflow-hidden rounded-lg border border-border">
                <DataTable
                    data={sampleOrders}
                    columns={columns}
                    getRowId={getRowId}
                    selectable
                    caption={t('sample.table.caption')}
                />
            </div>
        </PreviewSection>
    );
}
