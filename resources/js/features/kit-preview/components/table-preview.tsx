import { useTranslation } from 'react-i18next';

import { StatusBadge } from '@/components/status-badge';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { PreviewSection } from '@/features/kit-preview/components/preview-section';
import { sampleOrders } from '@/features/kit-preview/lib/sample-orders';
import { formatDate, formatMoney } from '@/lib/format';

/** The plain Table (320:212, 320:337): header cells, Text, Person, Amount, Badge and Date cells; hover and selected rows. */
export function TablePreview() {
    const { t, i18n } = useTranslation('kit');

    return (
        <PreviewSection
            id="table"
            title={t('sections.table')}
            figmaNode="320:212 · 320:337 · 321:136"
        >
            <div className="overflow-hidden rounded-lg border border-border">
                <Table aria-label={t('sample.table.caption')}>
                    <TableHeader>
                        <TableRow>
                            <TableHead>
                                <Checkbox
                                    aria-label={t('table.select_all', {
                                        ns: 'ui',
                                    })}
                                />
                            </TableHead>
                            <TableHead>{t('sample.table.id')}</TableHead>
                            <TableHead>{t('sample.table.customer')}</TableHead>
                            <TableHead className="text-end">
                                {t('sample.table.amount')}
                            </TableHead>
                            <TableHead>{t('sample.table.status')}</TableHead>
                            <TableHead>{t('sample.table.date')}</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {sampleOrders.map((order, index) => (
                            <TableRow
                                key={order.id}
                                data-state={
                                    index === 2 ? 'selected' : undefined
                                }
                            >
                                <TableCell>
                                    <Checkbox
                                        defaultChecked={index === 2}
                                        aria-label={t('table.select_row', {
                                            ns: 'ui',
                                            name: order.id,
                                        })}
                                    />
                                </TableCell>
                                <TableCell>
                                    <bdi>{order.id}</bdi>
                                </TableCell>
                                <TableCell>
                                    <span className="flex items-center gap-2.5">
                                        <Avatar size="sm">
                                            <AvatarFallback>
                                                {t('sample.initials')}
                                            </AvatarFallback>
                                        </Avatar>
                                        <span className="font-medium">
                                            {t(
                                                `sample.table.rows.${order.customerKey}`,
                                            )}
                                        </span>
                                    </span>
                                </TableCell>
                                <TableCell className="text-end font-medium tabular-nums">
                                    {formatMoney(
                                        order.amountDirham,
                                        i18n.language,
                                    )}
                                </TableCell>
                                <TableCell>
                                    <StatusBadge status={order.status} />
                                </TableCell>
                                <TableCell>
                                    <span className="flex flex-col">
                                        <span>
                                            {formatDate(
                                                order.placedAt,
                                                i18n.language,
                                                {
                                                    dateStyle: 'long',
                                                    timeZone: 'Africa/Tripoli',
                                                },
                                            )}
                                        </span>
                                        <span className="text-xs text-muted-foreground">
                                            {formatDate(
                                                order.placedAt,
                                                i18n.language,
                                                {
                                                    timeStyle: 'short',
                                                    timeZone: 'Africa/Tripoli',
                                                },
                                            )}
                                        </span>
                                    </span>
                                </TableCell>
                            </TableRow>
                        ))}
                    </TableBody>
                </Table>
            </div>
        </PreviewSection>
    );
}
