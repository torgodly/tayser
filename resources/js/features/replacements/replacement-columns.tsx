import { ShoppingCart01Icon } from '@hugeicons/core-free-icons';
import { createColumnHelper } from '@tanstack/react-table';
import type { TFunction } from 'i18next';

import type { DataTableFeatures } from '@/components/data-table';
import { MoneyText } from '@/components/money-text';
import { RowActions, type RowAction } from '@/components/row-actions';
import { Icon } from '@/components/ui/icon';

import {
    CustomerCell,
    ProblemCell,
    ReplacementStatusBadge,
    RequestCell,
} from './replacement-cells';
import {
    actionsFor,
    rowActionIcons,
    type ReplacementRowAction,
} from './replacement-row-actions';
import type { ReplacementRow } from './types';

const helper = createColumnHelper<DataTableFeatures, ReplacementRow>();

/**
 * The replacements table's columns in Figma's reading order (MW-5.0): «الطلب» (the rest) with the cart glyph,
 * «الزبون» 200, «قيمة الطلب» 150, «المشكلة» 180, «الحالة» 150 and the ⋯ menu 64. Under 1024 the value gives way (it is
 * in the panel), so the status and ⋯ stay in reach.
 */
export function replacementColumns(
    t: TFunction,
    onAction: (action: ReplacementRowAction, request: ReplacementRow) => void,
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
                    {t('table.request')}
                </span>
            ),
            cell: (info) => (
                <RequestCell
                    request={info.row.original}
                    onOpen={() => onAction('open', info.row.original)}
                />
            ),
        }),
        helper.accessor('customer', {
            enableSorting: false,
            header: t('table.customer'),
            meta: { className: 'w-40 xl:w-50' },
            cell: (info) => <CustomerCell customer={info.getValue()} />,
        }),
        helper.accessor((row) => row.order.total_amount, {
            id: 'amount',
            enableSorting: false,
            header: t('table.amount'),
            meta: { className: 'hidden w-37.5 lg:table-cell' },
            cell: (info) => (
                <MoneyText dirham={info.getValue()} className="font-medium" />
            ),
        }),
        helper.accessor('defect_summary', {
            enableSorting: false,
            header: t('table.problem'),
            meta: { className: 'w-36 xl:w-45' },
            cell: (info) => <ProblemCell request={info.row.original} />,
        }),
        helper.accessor('status', {
            enableSorting: false,
            header: t('table.status'),
            meta: { className: 'w-32.5 xl:w-37.5' },
            cell: (info) => <ReplacementStatusBadge status={info.getValue()} />,
        }),
        helper.display({
            id: 'actions',
            meta: { className: 'w-16' },
            header: () => <span className="sr-only">{t('table.actions')}</span>,
            cell: (info) => (
                <RowActions
                    rowLabel={info.row.original.reference}
                    actions={actionsFor(info.row.original).map(
                        (action): RowAction => ({
                            label: t(`row_menu.${action}`),
                            icon: rowActionIcons[action],
                            destructive: action === 'reject',
                            onSelect: () => onAction(action, info.row.original),
                        }),
                    )}
                />
            ),
        }),
    ]);
}
