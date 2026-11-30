import {
    ArrowTurnBackwardIcon,
    PencilEdit01Icon,
} from '@hugeicons/core-free-icons';
import { useTranslation } from 'react-i18next';

import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Icon } from '@/components/ui/icon';
import { TableCell, TableRow } from '@/components/ui/table';
import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { cn } from '@/lib/utils';

import {
    InstallmentBadge,
    VisibilityBadge,
    type RowBadge,
} from './product-badges';
import { AvailableCell, PriceCell, ProductCell } from './product-row-cells';
import { columns } from './products-table-head';
import type { ProductRow as Row } from './types';

const divided = 'border-e border-border-subtle';
const cell = 'h-16';

/** Whether an ISO time falls on the viewer's today. */
function isToday(value: string): boolean {
    return new Date(value).toDateString() === new Date().toDateString();
}

/**
 * One MW-2.0 table row (4103:41401), 64 high: the checkbox, the product, category, the merchant's price, the quantity
 * available, installments and «الظهور» (or today's price state), and the quick-edit pencil (the whole row opens it
 * too); an archived row offers «استعادة» instead.
 */
export function ProductRow({
    row,
    selected,
    lowBasis,
    pendingPrice,
    onSelect,
    onEdit,
    onRestore,
}: {
    row: Row;
    selected: boolean | null;
    lowBasis: boolean;
    pendingPrice: number | null;
    onSelect: (selected: boolean) => void;
    onEdit: (() => void) | null;
    onRestore: (() => void) | null;
}) {
    const { t } = useTranslation('products');
    const changedToday =
        row.price_change !== null && isToday(row.price_change.at);
    const archived = row.status === 'archived';
    const open = archived ? null : onEdit;
    const badge: RowBadge =
        pendingPrice !== null
            ? 'price_check'
            : changedToday && row.visibility === 'published'
              ? 'price_changed'
              : row.visibility;

    return (
        <TableRow
            data-state={selected === true ? 'selected' : undefined}
            className="relative"
        >
            {selected !== null && (
                <TableCell
                    className={cn(cell, columns.select, 'relative z-10')}
                >
                    <Checkbox
                        aria-label={t('table.select', { name: row.name })}
                        checked={selected}
                        onCheckedChange={(checked) => onSelect(checked)}
                    />
                </TableCell>
            )}
            <TableCell className={cn(cell, divided, 'max-w-0')}>
                <ProductCell row={row} onOpen={open} />
            </TableCell>
            <TableCell className={cn(cell, columns.category, 'truncate')}>
                {row.category.name}
            </TableCell>
            <TableCell className={cn(cell, columns.price)}>
                <PriceCell
                    row={row}
                    changedToday={changedToday}
                    pending={pendingPrice}
                />
            </TableCell>
            <TableCell className={cn(cell, columns.available, divided)}>
                <AvailableCell row={row} lowBasis={lowBasis} />
            </TableCell>
            <TableCell className={cn(cell, columns.installments)}>
                <InstallmentBadge allowed={row.installments} />
            </TableCell>
            <TableCell className={cn(cell, columns.visibility)}>
                <VisibilityBadge value={badge} />
            </TableCell>
            {(onEdit !== null || onRestore !== null) && (
                <TableCell
                    className={cn(
                        cell,
                        columns.edit,
                        'relative z-10 px-3 text-center',
                    )}
                >
                    {archived && onRestore !== null ? (
                        <Tooltip>
                            <TooltipTrigger
                                describes={false}
                                render={
                                    <Button
                                        variant="ghost"
                                        size="icon-sm"
                                        aria-label={t('table.restore', {
                                            name: row.name,
                                        })}
                                        onClick={onRestore}
                                    />
                                }
                            >
                                <Icon icon={ArrowTurnBackwardIcon} size={18} />
                            </TooltipTrigger>
                            <TooltipContent>
                                {t('table.restore_tip')}
                            </TooltipContent>
                        </Tooltip>
                    ) : (
                        onEdit !== null && (
                            <Button
                                variant="ghost"
                                size="icon-sm"
                                className="in-data-[state=selected]:bg-surface"
                                aria-label={t('table.edit', { name: row.name })}
                                onClick={onEdit}
                            >
                                <Icon icon={PencilEdit01Icon} size={18} />
                            </Button>
                        )
                    )}
                </TableCell>
            )}
        </TableRow>
    );
}
