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
 * The orders table's columns in Figma's reading order (4147:60962, Global DS header): «الطلب» with the 18 px cart
 * glyph, «الزبون», «القيمة», «المهلة», «الحالة» and the ⋯ menu at the inline end.
 */
export function orderColumns(
    t: TFunction,
    options: {
        canRespond: boolean;
        canTransfer: boolean;
        onAction: (action: OrderRowAction, order: OrderRow) => void;
    },
) {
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
            cell: (info) => <OrderCustomerCell customer={info.getValue()} />,
        }),
        helper.accessor('total_amount', {
            enableSorting: false,
            header: t('table.amount'),
            cell: (info) => (
                <MoneyText dirham={info.getValue()} className="font-medium" />
            ),
        }),
        helper.accessor('respond_by', {
            enableSorting: false,
            header: t('table.deadline'),
            cell: (info) => <OrderDeadlineCell order={info.row.original} />,
        }),
        helper.accessor('status', {
            enableSorting: false,
            header: t('table.status'),
            cell: (info) => <OrderStatusBadge order={info.row.original} />,
        }),
        helper.display({
            id: 'actions',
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
