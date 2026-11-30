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

import type { ImportRowError, ImportSeverity } from '../types';

const tones = {
    error: 'danger',
    rejected: 'danger',
    warning: 'warning',
} as const;
const weight: Record<ImportSeverity, number> = {
    warning: 0,
    error: 1,
    rejected: 2,
};

/** The row's badge: its most serious issue. */
function severityOf(row: ImportRowError): ImportSeverity {
    return row.issues.reduce<ImportSeverity>(
        (worst, issue) =>
            weight[issue.severity] > weight[worst] ? issue.severity : worst,
        'warning',
    );
}

/**
 * The rows that were not imported (MW-2.3 4103:41515): الصف, المنتج (with its SKU, «—» without), المشكلة, الحل and
 * the severity badge (خطأ, مرفوض, تحذير); they change nothing until fixed and uploaded again.
 */
export function ImportErrorsTable({ rows }: { rows: ImportRowError[] }) {
    const { t, i18n } = useTranslation('products');
    const head = 'h-11 bg-subtle text-xs text-foreground-secondary';

    return (
        <div className="overflow-hidden rounded-xl border border-border">
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead scope="col" className={`${head} w-16`}>
                            {t('import.table.row')}
                        </TableHead>
                        <TableHead scope="col" className={head}>
                            {t('import.table.product')}
                        </TableHead>
                        <TableHead scope="col" className={head}>
                            {t('import.table.problem')}
                        </TableHead>
                        <TableHead scope="col" className={head}>
                            {t('import.table.fix')}
                        </TableHead>
                        <TableHead scope="col" className={`${head} w-24`}>
                            <span className="sr-only">
                                {t('import.table.state')}
                            </span>
                        </TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {rows.map((row) => {
                        const severity = severityOf(row);

                        return (
                            <TableRow key={row.row} className="h-14">
                                <TableCell className="tabular-nums">
                                    {formatNumber(row.row, i18n.language)}
                                </TableCell>
                                <TableCell>
                                    <span className="flex flex-col gap-0.5">
                                        <span className="font-medium">
                                            {row.name ??
                                                t('import.table.no_name')}
                                        </span>
                                        <bdi className="self-start text-xs text-muted-foreground">
                                            {row.sku ??
                                                t('import.table.no_name')}
                                        </bdi>
                                    </span>
                                </TableCell>
                                <TableCell className="whitespace-normal">
                                    {row.issues
                                        .map((issue) => issue.problem)
                                        .join(' · ')}
                                </TableCell>
                                <TableCell className="whitespace-normal">
                                    {[
                                        ...new Set(
                                            row.issues.map(
                                                (issue) => issue.fix,
                                            ),
                                        ),
                                    ].join(' · ')}
                                </TableCell>
                                <TableCell>
                                    <Badge tone={tones[severity]}>
                                        {t(`import.table.${severity}`)}
                                    </Badge>
                                </TableCell>
                            </TableRow>
                        );
                    })}
                </TableBody>
            </Table>
        </div>
    );
}
