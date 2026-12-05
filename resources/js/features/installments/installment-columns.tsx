import {
    HourglassIcon,
    Invoice03Icon,
    ShoppingCart01Icon,
    AlertCircleIcon,
} from '@hugeicons/core-free-icons';
import { createColumnHelper } from '@tanstack/react-table';
import type { TFunction } from 'i18next';

import type { DataTableFeatures } from '@/components/data-table';
import { MoneyText } from '@/components/money-text';
import { PersonCell } from '@/components/person-cell';
import { RowActions } from '@/components/row-actions';
import { Icon } from '@/components/ui/icon';

import {
    InstallmentDetailCell,
    InstallmentOrderCell,
    InstallmentStateBadge,
} from './installment-cells';
import { installmentState } from './installment-state';
import type { InstallmentRow } from './types';

const helper = createColumnHelper<DataTableFeatures, InstallmentRow>();

/** What a row's ⋯ menu and the order number open. */
export type InstallmentStep = 'plan' | 'failure' | 'awaiting';

const stepIcons = {
    plan: Invoice03Icon,
    failure: AlertCircleIcon,
    awaiting: HourglassIcon,
} as const;

/**
 * The list's columns in Figma's reading order (4176:79999, widths as drawn): «الطلب والقسط» with the cart glyph,
 * «الزبون» 200, «القسط» 150, «التفاصيل» 130, «الحالة» 150 and the ⋯ menu 64 (the failure or the bank's wait, then
 * «عرض أقساط الزبون»).
 */
export function installmentColumns(
    t: TFunction,
    onStep: (step: InstallmentStep, row: InstallmentRow) => void,
) {
    return helper.columns([
        helper.accessor('order_reference', {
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
                <InstallmentOrderCell
                    row={info.row.original}
                    onOpen={() => onStep('plan', info.row.original)}
                />
            ),
        }),
        helper.accessor('customer', {
            enableSorting: false,
            header: t('table.customer'),
            meta: { className: 'w-50' },
            cell: (info) => (
                <PersonCell
                    name={info.getValue()}
                    phone={info.row.original.phone}
                />
            ),
        }),
        helper.accessor('amount', {
            enableSorting: false,
            header: t('table.amount'),
            meta: { className: 'w-37.5' },
            cell: (info) => (
                <MoneyText dirham={info.getValue()} className="font-medium" />
            ),
        }),
        helper.display({
            id: 'details',
            header: t('table.details'),
            meta: { className: 'hidden w-32.5 lg:table-cell' },
            cell: (info) => <InstallmentDetailCell row={info.row.original} />,
        }),
        helper.accessor('status', {
            enableSorting: false,
            header: t('table.state'),
            meta: { className: 'w-37.5' },
            cell: (info) => (
                <InstallmentStateBadge
                    state={installmentState(
                        info.row.original,
                        info.row.original.salary_moved,
                    )}
                />
            ),
        }),
        helper.display({
            id: 'actions',
            header: () => <span className="sr-only">{t('table.actions')}</span>,
            meta: { className: 'w-16' },
            cell: (info) => {
                const row = info.row.original;
                const state = installmentState(row, row.salary_moved);
                const steps: InstallmentStep[] = [
                    ...(state === 'failed' ? (['failure'] as const) : []),
                    ...(state === 'awaiting' ? (['awaiting'] as const) : []),
                    'plan',
                ];

                return (
                    <RowActions
                        rowLabel={row.order_reference}
                        actions={steps.map((step) => ({
                            label: t(`row_menu.${step}`),
                            icon: stepIcons[step],
                            onSelect: () => onStep(step, row),
                        }))}
                    />
                );
            },
        }),
    ]);
}
