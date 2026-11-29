import { useTranslation } from 'react-i18next';

import { Badge } from '@/components/ui/badge';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { formatNumber } from '@/lib/format';

import type { ProductImport } from '../types';

/**
 * The rows that were not imported (MW-2.3 4103:41515): the row number, the product named in it, the problem and the
 * «خطأ» badge; they change nothing until fixed and uploaded again.
 */
export function ImportErrorsTable({
    rows,
}: {
    rows: ProductImport['row_errors'];
}) {
    const { t, i18n } = useTranslation('products');

    return (
        <div className="overflow-hidden rounded-xl border border-border">
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead className="h-11 w-16 bg-subtle">
                            {t('import.table.row')}
                        </TableHead>
                        <TableHead className="h-11 bg-subtle">
                            {t('import.table.product')}
                        </TableHead>
                        <TableHead className="h-11 bg-subtle">
                            {t('import.table.problem')}
                        </TableHead>
                        <TableHead className="h-11 w-24 bg-subtle">
                            <span className="sr-only">
                                {t('import.table.state')}
                            </span>
                        </TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {rows.map((row) => (
                        <TableRow key={row.row} className="h-14">
                            <TableCell className="tabular-nums">
                                {formatNumber(row.row, i18n.language)}
                            </TableCell>
                            <TableCell className="font-medium">
                                {row.name ?? t('import.table.no_name')}
                            </TableCell>
                            <TableCell className="whitespace-normal">
                                {row.messages.join(' · ')}
                            </TableCell>
                            <TableCell>
                                <Badge tone="danger">
                                    {t('import.table.error')}
                                </Badge>
                            </TableCell>
                        </TableRow>
                    ))}
                </TableBody>
            </Table>
        </div>
    );
}
