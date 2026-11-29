import {
    CancelCircleIcon,
    CheckmarkCircle02Icon,
    ViewIcon,
} from '@hugeicons/core-free-icons';
import { createColumnHelper } from '@tanstack/react-table';

import type { DataTableFeatures } from '@/components/data-table';
import { AmountCell } from '@/components/money-text';
import { RowActions } from '@/components/row-actions';
import { StatusBadge } from '@/components/status-badge';
import type { SampleRow } from '@/features/kit-preview/lib/sample-composites';

const helper = createColumnHelper<DataTableFeatures, SampleRow>();

/** DataTable presets in use: text + sub, an Amount column at the inline end, a domain StatusBadge and row actions. */
export const listColumns = helper.columns([
    helper.accessor('id', {
        header: 'الطلب',
        cell: (info) => (
            <span className="flex flex-col items-start">
                <span className="font-medium">{info.getValue()}</span>
                <span className="text-xs text-muted-foreground">
                    {info.row.original.product}
                </span>
            </span>
        ),
    }),
    helper.accessor('customer', {
        header: 'الزبون',
        cell: (info) => (
            <span className="flex flex-col items-start">
                <span className="font-medium">{info.getValue()}</span>
                <bdi className="text-xs text-muted-foreground">
                    {info.row.original.phone}
                </bdi>
            </span>
        ),
    }),
    helper.accessor('amountDirham', {
        header: 'القيمة',
        meta: { align: 'end' },
        cell: (info) => <AmountCell dirham={info.getValue()} />,
    }),
    helper.accessor('status', {
        header: 'الحالة',
        enableSorting: false,
        cell: (info) => (
            <StatusBadge domain="order_status" status={info.getValue()} />
        ),
    }),
    helper.display({
        id: 'actions',
        header: () => <span className="sr-only">إجراءات</span>,
        cell: (info) => (
            <RowActions
                rowLabel={info.row.original.id}
                actions={[
                    {
                        label: 'عرض التفاصيل',
                        icon: ViewIcon,
                        onSelect: () => undefined,
                    },
                    {
                        label: 'قبول الطلب',
                        icon: CheckmarkCircle02Icon,
                        onSelect: () => undefined,
                    },
                    {
                        label: 'رفض الطلب',
                        icon: CancelCircleIcon,
                        onSelect: () => undefined,
                        destructive: true,
                    },
                ]}
            />
        ),
    }),
]);
