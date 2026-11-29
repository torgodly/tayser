import { PencilEdit01Icon } from '@hugeicons/core-free-icons';
import { useTranslation } from 'react-i18next';

import { MoneyText } from '@/components/money-text';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Icon } from '@/components/ui/icon';
import { TableCell, TableRow } from '@/components/ui/table';
import { formatNumber } from '@/lib/format';

import { InstallmentBadge, VisibilityBadge } from './product-badges';
import { ProductThumb } from './product-thumb';
import type { ProductRow as Row } from './types';

const divided = 'border-e border-border-subtle';

/**
 * One MW-2.0 table row (4103:41401): the checkbox, the product (40 px image, name, SKU and its one option), category,
 * the merchant's own price, the quantity available after reservations («بعد 3 محجوزة», «نفد»), installments and
 * visibility badges, and the quick-edit pencil for staff who edit products.
 */
export function ProductRow({
    row,
    selected,
    onSelect,
    onEdit,
}: {
    row: Row;
    selected: boolean | null;
    onSelect: (selected: boolean) => void;
    onEdit: (() => void) | null;
}) {
    const { t, i18n } = useTranslation('products');
    const sub =
        row.stock.available === 0
            ? t('table.sold_out')
            : row.stock.reserved > 0
              ? t('table.after_reserved', {
                    count: row.stock.reserved,
                    reserved: formatNumber(row.stock.reserved, i18n.language),
                })
              : t('table.no_reserved');

    return (
        <TableRow data-state={selected === true ? 'selected' : undefined}>
            {selected !== null && (
                <TableCell className="w-14">
                    <Checkbox
                        aria-label={t('table.select', { name: row.name })}
                        checked={selected}
                        onCheckedChange={(checked) => onSelect(checked)}
                    />
                </TableCell>
            )}
            <TableCell className={divided}>
                <span className="flex items-center gap-3">
                    <ProductThumb src={row.image} />
                    <span className="flex min-w-0 flex-col gap-0.5">
                        <span className="truncate font-medium">{row.name}</span>
                        <bdi className="truncate text-xs text-muted-foreground">
                            {[
                                row.sku === null
                                    ? null
                                    : t('table.sku', { sku: row.sku }),
                                row.options,
                            ]
                                .filter((part) => part !== null)
                                .join(' · ')}
                        </bdi>
                    </span>
                </span>
            </TableCell>
            <TableCell className="w-30">{row.category.name}</TableCell>
            <TableCell className="w-32.5 font-medium">
                {row.price === null ? (
                    t('table.no_price')
                ) : (
                    <MoneyText dirham={row.price} />
                )}
            </TableCell>
            <TableCell className={`w-27.5 ${divided}`}>
                <span className="flex flex-col gap-0.5">
                    <span className="font-medium tabular-nums">
                        {formatNumber(row.stock.available, i18n.language)}
                    </span>
                    <span className="text-xs text-muted-foreground">{sub}</span>
                </span>
            </TableCell>
            <TableCell className="w-27.5">
                <InstallmentBadge allowed={row.installments} />
            </TableCell>
            <TableCell className="w-25">
                <VisibilityBadge value={row.visibility} />
            </TableCell>
            {onEdit !== null && (
                <TableCell className="w-14 text-center">
                    <Button
                        variant="ghost"
                        size="icon-sm"
                        className="in-data-[state=selected]:bg-surface"
                        aria-label={t('table.edit', { name: row.name })}
                        onClick={onEdit}
                    >
                        <Icon icon={PencilEdit01Icon} size={18} />
                    </Button>
                </TableCell>
            )}
        </TableRow>
    );
}
