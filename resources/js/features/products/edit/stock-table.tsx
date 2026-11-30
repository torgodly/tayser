import { useTranslation } from 'react-i18next';

import { Input } from '@/components/ui/input';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { formatNumber } from '@/lib/format';

import type { BranchStockLine } from '../types';

/**
 * «المخزون حسب الفرع · يتحدّث فوراً» (MW-2.1 4103:41129): each branch with the quantity available after reservations
 * (a field where the staff member may change that branch's stock) and what open orders reserved.
 */
export function StockTable({
    lines,
    quantities,
    onQuantity,
}: {
    lines: BranchStockLine[];
    quantities: Record<string, number>;
    onQuantity: (branch: string, quantity: number) => void;
}) {
    const { t, i18n } = useTranslation('products');
    const number = (value: number) => formatNumber(value, i18n.language);

    return (
        <div className="overflow-hidden rounded-xl border border-border">
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead className="h-11 bg-surface">
                            {t('edit.stock_branch')}
                        </TableHead>
                        <TableHead className="h-11 w-28 bg-surface">
                            {t('edit.stock_available')}
                        </TableHead>
                        <TableHead className="h-11 w-24 bg-surface">
                            {t('edit.stock_reserved')}
                        </TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {lines.map((line) => {
                        const quantity =
                            quantities[line.branch.public_id] ?? line.quantity;

                        return (
                            <TableRow
                                key={line.branch.public_id}
                                className="h-15"
                            >
                                <TableCell>{line.branch.name}</TableCell>
                                <TableCell>
                                    {line.can_manage ? (
                                        <Input
                                            type="number"
                                            inputMode="numeric"
                                            dir="ltr"
                                            min={0}
                                            className="h-9 w-20 border-transparent bg-transparent shadow-none hover:border-input focus-visible:border-ring"
                                            aria-label={t(
                                                'edit.stock_available_of',
                                                { branch: line.branch.name },
                                            )}
                                            value={String(
                                                Math.max(
                                                    0,
                                                    quantity - line.reserved,
                                                ),
                                            )}
                                            onChange={(event) =>
                                                onQuantity(
                                                    line.branch.public_id,
                                                    Math.max(
                                                        0,
                                                        Number(
                                                            event.currentTarget
                                                                .value,
                                                        ) || 0,
                                                    ) + line.reserved,
                                                )
                                            }
                                        />
                                    ) : (
                                        <span className="tabular-nums">
                                            {number(line.available)}
                                        </span>
                                    )}
                                </TableCell>
                                <TableCell className="tabular-nums">
                                    {number(line.reserved)}
                                </TableCell>
                            </TableRow>
                        );
                    })}
                </TableBody>
            </Table>
        </div>
    );
}
