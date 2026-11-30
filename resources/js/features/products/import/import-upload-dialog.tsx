import { useForm, useHttp } from '@inertiajs/react';
import { ArrowRight01Icon, Download04Icon } from '@hugeicons/core-free-icons';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';

import { CheckOption } from '@/components/check-option';
import { FileDropzone } from '@/components/file-dropzone';
import { FormMessage } from '@/components/form-message';
import { ResultDialog } from '@/components/result-dialog';
import { Button } from '@/components/ui/button';
import { Icon } from '@/components/ui/icon';
import merchant from '@/routes/merchant';

import type { NamedRef } from '../types';
import { ImportBranchPicker } from './import-branch-picker';
import { ImportFileRow, type ImportRowCount } from './import-file-row';

const MAX_BYTES = 5 * 1024 * 1024;

/**
 * «استيراد من Excel» (MW-2.3 4133:45886): 1 · the template (its columns), 2 · the file (.xlsx, .xls or .csv up to
 * 5 MB, its rows counted by the server as soon as it is picked), then «ابدأ الاستيراد». The owner also picks the
 * branch whose quantities the file sets (one per file), and may confirm price moves above 30% for the whole file.
 */
export function ImportUploadDialog({
    branches,
    onClose,
}: {
    branches: NamedRef[];
    onClose: () => void;
}) {
    const { t } = useTranslation('products');
    const [count, setCount] = useState<ImportRowCount | null>(null);
    const counter = useHttp<{ file: File | null }, ImportRowCount>({
        file: null,
    });
    const form = useForm<{
        file: File | null;
        branch: string;
        confirm_large_price_changes: boolean;
    }>({
        file: null,
        branch: branches[0]?.public_id ?? '',
        confirm_large_price_changes: false,
    });
    const file = form.data.file;
    const choose = (picked: File | null) => {
        form.setData('file', picked);
        setCount(null);

        if (picked !== null) {
            counter.transform(() => ({ file: picked }));
            counter
                .post(merchant.products.imports.count.url(), {
                    onSuccess: setCount,
                    onHttpException: () => false,
                    onNetworkError: () => false,
                })
                .catch(() => undefined);
        }
    };

    return (
        <ResultDialog
            title={t('import.title')}
            open
            onOpenChange={(open) => !open && onClose()}
            actions={
                <Button
                    size="xl"
                    disabled={
                        file === null ||
                        counter.processing ||
                        (count !== null && count.failure_reason !== null)
                    }
                    loading={form.processing}
                    onClick={() =>
                        form.post(merchant.products.imports.store.url(), {
                            forceFormData: true,
                        })
                    }
                >
                    {t('import.start')}
                </Button>
            }
        >
            <p className="text-sm text-foreground-secondary">
                {t('import.description')}
            </p>
            <h3 className="text-base font-bold text-foreground">
                {t('import.step_template')}
            </h3>
            <a
                href={merchant.products.importTemplate.url()}
                className="flex items-center gap-3 rounded-xl bg-subtle p-4 outline-none hover:bg-hover focus-visible:shadow-focus"
            >
                <Icon icon={Download04Icon} className="text-icon-secondary" />
                <span className="flex flex-1 flex-col gap-0.5">
                    <bdi className="text-sm font-bold text-foreground">
                        {t('import.template_name')}
                    </bdi>
                    <span className="text-xs text-muted-foreground">
                        {t('import.template_columns')}
                    </span>
                </span>
                <Icon icon={ArrowRight01Icon} className="text-icon-tertiary" />
            </a>
            <h3 className="text-base font-bold text-foreground">
                {t('import.step_file')}
            </h3>
            {file === null ? (
                <FileDropzone
                    action={t('import.choose')}
                    hint={t('import.file_hint')}
                    accept={['.xlsx', '.xls', '.csv']}
                    maxSizeBytes={MAX_BYTES}
                    error={form.errors.file}
                    onFilesAccepted={(files) => choose(files[0] ?? null)}
                />
            ) : (
                <ImportFileRow
                    file={file}
                    count={count}
                    counting={counter.processing}
                    onReplace={() => choose(null)}
                />
            )}
            {form.errors.file !== undefined && file !== null && (
                <FormMessage>{form.errors.file}</FormMessage>
            )}
            {branches.length > 1 && (
                <ImportBranchPicker
                    branches={branches}
                    value={form.data.branch}
                    onChange={(branch) => form.setData('branch', branch)}
                />
            )}
            <CheckOption
                name="confirm_large_price_changes"
                label={t('import.confirm_large')}
                description={t('import.confirm_large_hint')}
                checked={form.data.confirm_large_price_changes}
                onCheckedChange={(checked) =>
                    form.setData('confirm_large_price_changes', checked)
                }
            />
        </ResultDialog>
    );
}
