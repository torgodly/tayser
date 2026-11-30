import {
    AlertCircleIcon,
    CheckmarkCircle02Icon,
    FileRemoveIcon,
} from '@hugeicons/core-free-icons';
import { useTranslation } from 'react-i18next';

import { ResultDialog } from '@/components/result-dialog';
import { ResultPanel } from '@/components/result-panel';
import { SummaryList } from '@/components/summary-list';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button, buttonVariants } from '@/components/ui/button';
import { formatNumber } from '@/lib/format';
import merchant from '@/routes/merchant';

import type { ProductImport } from '../types';
import { ImportErrorList } from './import-error-list';

const UNREADABLE = ['invalid_file', 'columns_changed', 'no_rows'];

/**
 * «نتيجة الاستيراد» (MW-2.3): every row in (4133:46720, new products as drafts until they get images, existing ones
 * matched by name updated), some rows with errors (4119:26732), no row in (4133:47002), or a file that could not be
 * read (4133:46448, nothing changes). Rejected rows list their reasons, with the errors file to fix and re-upload.
 */
export function ImportResultDialog({
    result,
    onClose,
    onRetry,
}: {
    result: ProductImport;
    onClose: () => void;
    onRetry: () => void;
}) {
    const { t, i18n } = useTranslation('products');
    const number = (value: number) => formatNumber(value, i18n.language);
    const unreadable =
        result.failure_reason !== null &&
        UNREADABLE.includes(result.failure_reason);
    const download = (primary: boolean) =>
        result.has_errors_file && (
            <a
                href={merchant.products.imports.errors.url(result.public_id)}
                className={buttonVariants({
                    size: 'xl',
                    variant: primary ? 'default' : 'outline',
                })}
            >
                {t('import.download_errors')}
            </a>
        );

    if (unreadable) {
        return (
            <ResultDialog
                title={t('import.title')}
                open
                onOpenChange={(open) => !open && onClose()}
                actions={
                    <>
                        <a
                            href={merchant.products.importTemplate.url()}
                            className={buttonVariants({ size: 'xl' })}
                        >
                            {t('import.download_template')}
                        </a>
                        <Button size="xl" variant="ghost" onClick={onRetry}>
                            {t('import.choose_other')}
                        </Button>
                    </>
                }
            >
                <ResultPanel
                    icon={FileRemoveIcon}
                    tone="danger"
                    title={t('import.invalid_title')}
                    description={t(`import.failure.${result.failure_reason}`)}
                    live
                />
            </ResultDialog>
        );
    }

    const done = result.status === 'completed';
    const none = result.status === 'failed';

    return (
        <ResultDialog
            title={t('import.result_title')}
            open
            onOpenChange={(open) => !open && onClose()}
            actions={
                <>
                    {download(true)}
                    <a
                        href={merchant.products.imports.show.url(
                            result.public_id,
                        )}
                        className={buttonVariants({
                            variant: 'link',
                            className: 'self-center',
                        })}
                    >
                        {t('import.details')}
                    </a>
                    <Button
                        size="xl"
                        variant={done ? 'default' : 'ghost'}
                        onClick={onClose}
                    >
                        {t(done ? 'import.view_products' : 'import.done')}
                    </Button>
                </>
            }
        >
            {none && (
                <Alert tone="danger">
                    <AlertTitle>
                        {t('import.none_alert_title', {
                            count: result.error_rows,
                            formatted: number(result.error_rows),
                        })}
                    </AlertTitle>
                    <AlertDescription>
                        {t('import.none_alert_description')}
                    </AlertDescription>
                </Alert>
            )}
            <ResultPanel
                icon={done ? CheckmarkCircle02Icon : AlertCircleIcon}
                tone={done ? 'success' : 'warning'}
                title={
                    done
                        ? t('import.all_title', {
                              count: result.valid_rows,
                              formatted: number(result.valid_rows),
                          })
                        : none
                          ? t('import.none_title')
                          : t('import.partial_title', {
                                valid: number(result.valid_rows),
                                total: number(result.total_rows),
                            })
                }
                description={t(
                    done
                        ? 'import.all_description'
                        : none
                          ? 'import.none_description'
                          : 'import.partial_description',
                    {
                        count: result.error_rows,
                        formatted: number(result.error_rows),
                    },
                )}
            />
            {done ? (
                <SummaryList
                    entries={[
                        {
                            id: 'new',
                            label: t('import.created'),
                            value: number(result.created_count),
                        },
                        {
                            id: 'updated',
                            label: t('import.updated'),
                            value: number(result.updated_count),
                        },
                        {
                            id: 'errors',
                            label: t('import.errors'),
                            value: number(result.error_rows),
                            emphasis: true,
                        },
                    ]}
                />
            ) : (
                <ImportErrorList rows={result.row_errors} />
            )}
        </ResultDialog>
    );
}
