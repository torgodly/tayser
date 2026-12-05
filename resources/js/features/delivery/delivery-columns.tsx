import { ShoppingCart01Icon } from '@hugeicons/core-free-icons';
import { createColumnHelper } from '@tanstack/react-table';
import type { TFunction } from 'i18next';

import type { DataTableFeatures } from '@/components/data-table';
import { MoneyText } from '@/components/money-text';
import { PersonCell } from '@/components/person-cell';
import { RowActions } from '@/components/row-actions';
import { Icon } from '@/components/ui/icon';

import {
    DeliveryDriverCell,
    DeliveryOrderCell,
    DeliveryStateBadge,
} from './delivery-cells';
import {
    reassignIcon,
    stepIcons,
    stepsFor,
    type DeliveryStep,
} from './delivery-row-actions';
import type { DeliveryRow } from './types';

const helper = createColumnHelper<DataTableFeatures, DeliveryRow>();

/**
 * The board's columns in Figma's reading order (4158:67541, Global DS header) at Figma's fixed widths, as on the
 * orders list: «الطلب» (the rest, 382 at 1440) with the 18 px cart glyph, «الزبون» 200, «القيمة» 150, «السائق» 130,
 * «الحالة» 150 and the ⋯ menu 64 at the inline end (the order's steps, then «فتح الطلب»). Under 1024 the amount gives
 * way (it is in the panel), so the driver, status and ⋯ stay in reach.
 */
export function deliveryColumns(
    t: TFunction,
    onStep: (step: DeliveryStep, row: DeliveryRow) => void,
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
                <DeliveryOrderCell
                    row={info.row.original}
                    onOpen={() => onStep('open', info.row.original)}
                />
            ),
        }),
        helper.accessor('customer', {
            enableSorting: false,
            header: t('table.customer'),
            meta: { className: 'w-40 xl:w-50' },
            cell: (info) => (
                <PersonCell
                    name={info.getValue().name}
                    phone={info.getValue().phone}
                />
            ),
        }),
        helper.accessor('total_amount', {
            enableSorting: false,
            header: t('table.amount'),
            meta: { className: 'hidden w-37.5 lg:table-cell' },
            cell: (info) => (
                <MoneyText dirham={info.getValue()} className="font-medium" />
            ),
        }),
        helper.display({
            id: 'driver',
            header: t('table.driver.title'),
            meta: { className: 'w-32.5' },
            cell: (info) => <DeliveryDriverCell row={info.row.original} />,
        }),
        helper.accessor('tab', {
            enableSorting: false,
            header: t('table.state'),
            meta: { className: 'w-32.5 xl:w-37.5' },
            cell: (info) => <DeliveryStateBadge tab={info.getValue()} />,
        }),
        helper.display({
            id: 'actions',
            meta: { className: 'w-16' },
            header: () => <span className="sr-only">{t('table.actions')}</span>,
            cell: (info) => {
                const row = info.row.original;
                const steps: DeliveryStep[] = [...stepsFor(row), 'open'];

                return (
                    <RowActions
                        rowLabel={row.reference}
                        actions={steps.map((step) => {
                            const reassign =
                                step === 'assign' && row.tab === 'assigned';

                            return {
                                label: t(
                                    reassign
                                        ? 'row_menu.reassign'
                                        : `row_menu.${step}`,
                                ),
                                icon: reassign ? reassignIcon : stepIcons[step],
                                destructive: step === 'failure',
                                onSelect: () => onStep(step, row),
                            };
                        })}
                    />
                );
            },
        }),
    ]);
}
