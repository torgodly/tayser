import { ShoppingCart01Icon, ViewIcon } from '@hugeicons/core-free-icons';
import { createColumnHelper } from '@tanstack/react-table';
import type { TFunction } from 'i18next';

import type { DataTableFeatures } from '@/components/data-table';
import { MoneyText } from '@/components/money-text';
import { RowActions } from '@/components/row-actions';
import { Icon } from '@/components/ui/icon';
import { formatRelativeTime } from '@/lib/format';

import { SaleCustomerCell } from './sale-customer-cell';
import { SaleStatusBadge } from './sale-status-badge';
import type { SaleRow } from './types';

const helper = createColumnHelper<DataTableFeatures, SaleRow>();

/** A sale's number: its order's once confirmed («TS-10530»), else the sale's own («SS-…»). */
export const saleNumber = (row: SaleRow) =>
    row.order?.reference ?? row.reference;

/**
 * The sales list's columns (MW-1.2 4103:43885, Global DS header): «الجلسة» with an 18 px cart glyph (number over the
 * products), the customer (avatar, abbreviated name over the masked phone; «—» and «لم يُمسح الرمز» before linking),
 * the amount, how long ago it started («قبل 3 د»), the status, and the ⋯ menu.
 */
export function salesColumns(
    t: TFunction,
    locale: string,
    onOpen: (session: string) => void,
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
                    {t('table.session')}
                </span>
            ),
            cell: (info) => (
                <span className="flex flex-col items-start">
                    <bdi className="font-medium">
                        {saleNumber(info.row.original)}
                    </bdi>
                    <span className="text-xs text-muted-foreground">
                        {[
                            t('table.items', {
                                count: info.row.original.items.count,
                            }),
                            ...info.row.original.items.names,
                        ].join(' · ')}
                    </span>
                </span>
            ),
        }),
        helper.accessor('customer', {
            enableSorting: false,
            header: t('table.customer'),
            cell: (info) => <SaleCustomerCell customer={info.getValue()} />,
        }),
        helper.accessor('amount', {
            enableSorting: false,
            header: t('table.amount'),
            cell: (info) => (
                <MoneyText dirham={info.getValue()} className="font-medium" />
            ),
        }),
        helper.accessor('created_at', {
            enableSorting: false,
            header: t('table.started'),
            cell: (info) => (
                <time dateTime={info.getValue()}>
                    {formatRelativeTime(info.getValue(), locale)}
                </time>
            ),
        }),
        helper.accessor('status', {
            enableSorting: false,
            header: t('table.status'),
            cell: (info) => <SaleStatusBadge status={info.getValue()} />,
        }),
        helper.display({
            id: 'actions',
            header: () => <span className="sr-only">{t('table.actions')}</span>,
            cell: (info) => (
                <RowActions
                    rowLabel={saleNumber(info.row.original)}
                    actions={[
                        {
                            label: t('table.open_action'),
                            icon: ViewIcon,
                            onSelect: () => onOpen(info.row.original.public_id),
                        },
                    ]}
                />
            ),
        }),
    ]);
}
