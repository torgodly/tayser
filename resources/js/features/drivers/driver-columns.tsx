import {
    Coins01Icon,
    Edit02Icon,
    ShoppingCart01Icon,
    UserBlock01Icon,
    UserCheck01Icon,
    ViewIcon,
} from '@hugeicons/core-free-icons';
import { createColumnHelper } from '@tanstack/react-table';
import type { TFunction } from 'i18next';

import type { DataTableFeatures } from '@/components/data-table';
import { MoneyText } from '@/components/money-text';
import { RowActions, type RowAction } from '@/components/row-actions';
import { Icon } from '@/components/ui/icon';

import {
    DriverNameCell,
    DriverStatusBadge,
    DriverTodayCell,
} from './driver-cells';
import type { DriverRow } from './types';

export type DriverStep = 'open' | 'edit' | 'settle' | 'suspend' | 'reactivate';

const icons = {
    open: ViewIcon,
    edit: Edit02Icon,
    settle: Coins01Icon,
    suspend: UserBlock01Icon,
    reactivate: UserCheck01Icon,
} as const;

const helper = createColumnHelper<DataTableFeatures, DriverRow>();

/**
 * The registry's columns in Figma's reading order (4158:68030, Global DS header) at Figma's fixed widths: «السائق»
 * (the rest, 582 at 1440) with the 18 px glyph, «كاش بعهدته» 150, «اليوم» 130, «الحالة» 150 and the ⋯ menu 64 (open,
 * edit, settle a difference, suspend or reactivate).
 */
export function driverColumns(
    t: TFunction,
    onStep: (step: DriverStep, driver: DriverRow) => void,
) {
    return helper.columns([
        helper.accessor('short_name', {
            enableSorting: false,
            header: () => (
                <span className="flex items-center gap-2">
                    <Icon
                        icon={ShoppingCart01Icon}
                        size={18}
                        className="text-icon-secondary"
                    />
                    {t('table.driver')}
                </span>
            ),
            cell: (info) => (
                <DriverNameCell
                    driver={info.row.original}
                    onOpen={() => onStep('open', info.row.original)}
                />
            ),
        }),
        helper.accessor('cash_in_custody_amount', {
            enableSorting: false,
            header: t('table.cash'),
            meta: { className: 'w-32.5 xl:w-37.5' },
            cell: (info) => (
                <MoneyText dirham={info.getValue()} className="font-medium" />
            ),
        }),
        helper.display({
            id: 'today',
            header: t('table.today.title'),
            meta: { className: 'w-32.5' },
            cell: (info) => <DriverTodayCell driver={info.row.original} />,
        }),
        helper.accessor('status', {
            enableSorting: false,
            header: t('table.status'),
            meta: { className: 'w-32.5 xl:w-37.5' },
            cell: (info) => <DriverStatusBadge status={info.getValue()} />,
        }),
        helper.display({
            id: 'actions',
            meta: { className: 'w-16' },
            header: () => <span className="sr-only">{t('table.actions')}</span>,
            cell: (info) => {
                const driver = info.row.original;
                const steps: DriverStep[] = [
                    'open',
                    'edit',
                    ...(driver.cash_shortfall > 0 || driver.cash_surplus > 0
                        ? (['settle'] as const)
                        : []),
                    driver.status === 'active' ? 'suspend' : 'reactivate',
                ];

                return (
                    <RowActions
                        rowLabel={driver.short_name}
                        actions={steps.map((step): RowAction => ({
                            label: t(`row_menu.${step}`),
                            icon: icons[step],
                            destructive: step === 'suspend',
                            onSelect: () => onStep(step, driver),
                        }))}
                    />
                );
            },
        }),
    ]);
}
