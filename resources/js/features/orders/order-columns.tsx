import { ShoppingCart01Icon } from '@hugeicons/core-free-icons';
import { createColumnHelper } from '@tanstack/react-table';
import type { TFunction } from 'i18next';

import type { DataTableFeatures } from '@/components/data-table';
import { MoneyText } from '@/components/money-text';
export type { OrderRowAction } from './order-row-actions';
import { RowActions, type RowAction } from '@/components/row-actions';
import { Icon } from '@/components/ui/icon';

import { OrderCell, OrderCustomerCell, OrderDeadlineCell } from './order-cells';
import {
    actionsFor,
    rowActionIcons,
    type OrderRowAction,
} from './order-row-actions';
import { OrderStatusBadge } from './order-status-badge';
import type { OrderRow } from './types';

const helper = createColumnHelper<DataTableFeatures, OrderRow>();

/**
 * The orders table's columns in Figma's reading order (4147:60962, Global DS header) at Figma's fixed widths, the same
 * in every state: «الطلب» (the rest) with the 18 px cart glyph, «الزبون» 200, «القيمة» 150 (the amount at the inline
 * end), «المهلة» 130, «الحالة» 150 and the ⋯ menu 64. With every branch in view (the owner) «الفرع» follows the
 * customer (from 1280; the chip names the branch below). Under 1024 the amount gives way (it is in the panel), so
 * status and ⋯ stay in reach.
 */
export function orderColumns(
    t: TFunction,
    options: {
        canRespond: boolean;
        canTransfer: boolean;
        showBranch: boolean;
        onAction: (action: OrderRowAction, order: OrderRow) => void;
    },
) {
    const branch = helper.accessor('branch', {
        enableSorting: false,
        header: t('table.branch'),
        meta: { className: 'hidden w-32.5 xl:table-cell' },
        cell: (info) => info.getValue().name,
    });

    return helper.columns([
        helper.accessor('reference', {
            enableSorting: false,
            header: () => (
                <span className="flex items-center gap-2">
                    <Icon
                        icon={ShoppingCart01Icon}
                        size={18}
                        className="text-icon-secondary"
                    />
                    {t('table.order')}
                </span>
            ),
            cell: (info) => (
                <OrderCell
                    order={info.row.original}
                    onOpen={() => options.onAction('open', info.row.original)}
                />
            ),
        }),
        helper.accessor('customer', {
            enableSorting: false,
            header: t('table.customer'),
            meta: { className: 'w-40 xl:w-50' },
            cell: (info) => <OrderCustomerCell customer={info.getValue()} />,
        }),
        ...(options.showBranch ? [branch] : []),
        helper.accessor('total_amount', {
            enableSorting: false,
            header: t('table.amount'),
            meta: { className: 'hidden w-37.5 lg:table-cell' },
            cell: (info) => (
                <MoneyText
                    dirham={info.getValue()}
                    className="block text-end font-medium"
                />
            ),
        }),
        helper.accessor('respond_by', {
            enableSorting: false,
            header: t('table.deadline'),
            meta: { className: 'w-32.5' },
            cell: (info) => <OrderDeadlineCell order={info.row.original} />,
        }),
        helper.accessor('status', {
            enableSorting: false,
            header: t('table.status'),
            meta: { className: 'w-32.5 xl:w-37.5' },
            cell: (info) => <OrderStatusBadge order={info.row.original} />,
        }),
        helper.display({
            id: 'actions',
            meta: { className: 'w-16' },
            header: () => <span className="sr-only">{t('table.actions')}</span>,
            cell: (info) => (
                <RowActions
                    rowLabel={info.row.original.reference}
                    actions={actionsFor(
                        info.row.original,
                        options.canRespond,
                        options.canTransfer,
                    ).map((action): RowAction => ({
                        label: t(`row_menu.${action}`),
                        icon: rowActionIcons[action],
                        destructive: action === 'reject',
                        onSelect: () =>
                            options.onAction(action, info.row.original),
                    }))}
                />
            ),
        }),
    ]);
}
