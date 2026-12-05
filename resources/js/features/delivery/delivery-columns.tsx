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
 * The board's columns in Figma's reading order (4158:67044, Global DS header): «الطلب» with the 18 px cart glyph,
 * «الزبون», «القيمة», «السائق», «الحالة» and the ⋯ menu at the inline end (the order's steps, then «فتح الطلب»).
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
            cell: (info) => (
                <MoneyText dirham={info.getValue()} className="font-medium" />
            ),
        }),
        helper.display({
            id: 'driver',
            header: t('table.driver.title'),
            cell: (info) => <DeliveryDriverCell row={info.row.original} />,
        }),
        helper.accessor('tab', {
            enableSorting: false,
            header: t('table.state'),
            cell: (info) => <DeliveryStateBadge tab={info.getValue()} />,
        }),
        helper.display({
            id: 'actions',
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
