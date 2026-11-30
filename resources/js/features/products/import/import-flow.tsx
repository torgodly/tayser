import { router } from '@inertiajs/react';
import { Loading03Icon } from '@hugeicons/core-free-icons';
import { useEffect } from 'react';
import { useTranslation } from 'react-i18next';

import { ResultDialog } from '@/components/result-dialog';
import { ResultPanel } from '@/components/result-panel';
import { SummaryList } from '@/components/summary-list';
import { Button } from '@/components/ui/button';
import { formatNumber } from '@/lib/format';

import type { NamedRef, ProductImport } from '../types';
import { ImportResultDialog } from './import-result-dialog';
import { ImportUploadDialog } from './import-upload-dialog';

const POLL_MS = 2000;

/**
 * MW-2.3 as windows over the list: choose and upload the file, then «جاري الاستيراد» (4133:46166, re-checked every
 * 2 s: «نستورد 50 منتجاً…», «تم التحقق 31 من 50»; the merchant can carry on in the background and is notified at
 * the end), then its result.
 */
export function ImportFlow({
    branches,
    current,
    choosing,
    onChoose,
    onClose,
}: {
    branches: NamedRef[];
    current: ProductImport | null;
    choosing: boolean;
    onChoose: (choosing: boolean) => void;
    onClose: () => void;
}) {
    const { t, i18n } = useTranslation('products');
    const number = (value: number) => formatNumber(value, i18n.language);
    const processing = current?.status === 'processing';

    useEffect(() => {
        if (!processing) {
            return;
        }

        const timer = window.setInterval(
            () => router.reload({ only: ['import'] }),
            POLL_MS,
        );

        return () => window.clearInterval(timer);
    }, [processing]);

    if (current === null) {
        return choosing ? (
            <ImportUploadDialog
                branches={branches}
                onClose={() => onChoose(false)}
            />
        ) : null;
    }

    if (current.status !== 'processing') {
        return (
            <ImportResultDialog
                result={current}
                onClose={onClose}
                onRetry={() => {
                    onClose();
                    onChoose(true);
                }}
            />
        );
    }

    return (
        <ResultDialog
            title={t('import.title')}
            open
            onOpenChange={(open) => !open && onClose()}
            actions={
                <Button size="xl" onClick={onClose}>
                    {t('import.background')}
                </Button>
            }
        >
            <ResultPanel
                icon={Loading03Icon}
                tone="info"
                title={t('import.processing_title', {
                    count: current.total_rows,
                    formatted: number(current.total_rows),
                })}
                description={t('import.processing_description')}
            />
            <SummaryList
                entries={[
                    {
                        id: 'file',
                        label: t('import.file'),
                        value: <bdi>{current.file_name}</bdi>,
                    },
                    {
                        id: 'rows',
                        label: t('import.lines'),
                        value: number(current.total_rows),
                    },
                    {
                        id: 'status',
                        label: t('import.checked'),
                        value: t('import.checked_of', {
                            done: number(current.processed_rows),
                            total: number(current.total_rows),
                        }),
                        emphasis: true,
                    },
                ]}
            />
        </ResultDialog>
    );
}
