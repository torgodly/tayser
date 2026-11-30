import { router } from '@inertiajs/react';
import {
    DashboardSquare01Icon,
    Download04Icon,
    Upload04Icon,
} from '@hugeicons/core-free-icons';
import { useEffect } from 'react';
import { useTranslation } from 'react-i18next';

import { EmptyStatePreset } from '@/components/empty-state-preset';
import { PanelPage } from '@/components/panel-page';
import { buttonVariants } from '@/components/ui/button';
import { Card, CardDescription, CardTitle } from '@/components/ui/card';
import { Icon } from '@/components/ui/icon';
import { formatNumber } from '@/lib/format';
import { cn } from '@/lib/utils';
import merchant from '@/routes/merchant';

import type { ProductImport } from '../types';
import { ImportErrorsTable } from './import-errors-table';
import { ImportSteps } from './import-steps';

/**
 * «استيراد منتجات» (MW-2.3 4103:41515): one import on its own page: its steps, the row totals (file rows, ready, with
 * errors, new products, price/stock updates) and the table of rows with errors; the errors file and a new upload.
 */
export function ProductImportScreen({ result }: { result: ProductImport }) {
    const { t, i18n } = useTranslation('products');
    const number = (value: number) => formatNumber(value, i18n.language);
    const totals = [
        { key: 'total', value: result.total_rows, tone: '' },
        {
            key: 'ready',
            value: result.valid_rows,
            tone: 'text-success-subtle-foreground',
        },
        {
            key: 'errors',
            value: result.error_rows,
            tone: 'text-destructive-subtle-foreground',
        },
        { key: 'created', value: result.created_count, tone: '' },
        { key: 'updated', value: result.updated_count, tone: '' },
    ];

    useEffect(() => {
        if (result.status !== 'processing') {
            return;
        }

        const timer = window.setInterval(
            () => router.reload({ only: ['import'] }),
            2000,
        );

        return () => window.clearInterval(timer);
    }, [result.status]);

    return (
        <PanelPage
            title={t('import.page_title')}
            icon={DashboardSquare01Icon}
            description={t('import.page_description', {
                count: result.total_rows,
                file: result.file_name ?? '',
                rows: number(result.total_rows),
            })}
            actions={
                <div className="flex flex-wrap gap-2">
                    {result.has_errors_file && (
                        <a
                            href={merchant.products.imports.errors.url(
                                result.public_id,
                            )}
                            className={buttonVariants({ variant: 'outline' })}
                        >
                            {t('import.download_errors')}
                            <Icon icon={Download04Icon} />
                        </a>
                    )}
                    <a
                        href={merchant.products.url()}
                        className={buttonVariants({ variant: 'outline' })}
                    >
                        {t('import.upload_another')}
                        <Icon icon={Upload04Icon} />
                    </a>
                </div>
            }
        >
            <ImportSteps status={result.status} />
            <dl className="grid grid-cols-2 gap-4 md:grid-cols-5">
                {totals.map((total) => (
                    <div key={total.key} className="flex flex-col gap-1">
                        <dt className="text-xs text-muted-foreground">
                            {t(`import.totals.${total.key}`)}
                        </dt>
                        <dd
                            className={cn(
                                'text-lg font-bold text-foreground tabular-nums',
                                total.tone,
                            )}
                        >
                            {number(total.value)}
                        </dd>
                    </div>
                ))}
            </dl>
            <Card className="gap-3 rounded-xl border-shell-card-border bg-shell-card">
                <CardTitle>{t('import.error_rows_title')}</CardTitle>
                <CardDescription>
                    {t('import.error_rows_sub', {
                        count: result.error_rows,
                        formatted: number(result.error_rows),
                    })}
                </CardDescription>
                {result.row_errors.length === 0 ? (
                    <EmptyStatePreset
                        preset="list"
                        title={t('import.no_errors_title')}
                        description={t('import.no_errors_description')}
                    />
                ) : (
                    <ImportErrorsTable rows={result.row_errors} />
                )}
            </Card>
        </PanelPage>
    );
}
