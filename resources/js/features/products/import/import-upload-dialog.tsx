import { useForm } from '@inertiajs/react';
import { Download04Icon, File01Icon } from '@hugeicons/core-free-icons';
import { useTranslation } from 'react-i18next';

import { CheckOption } from '@/components/check-option';
import { FileDropzone } from '@/components/file-dropzone';
import { FileItem } from '@/components/file-item';
import { ResultDialog } from '@/components/result-dialog';
import { Button } from '@/components/ui/button';
import { FieldError } from '@/components/ui/field';
import { Icon } from '@/components/ui/icon';
import { formatNumber } from '@/lib/format';
import merchant from '@/routes/merchant';

import type { NamedRef } from '../types';
import { ImportBranchPicker } from './import-branch-picker';

const MAX_BYTES = 5 * 1024 * 1024;

/**
 * «استيراد من Excel» (MW-2.3 4133:45886): 1 · the template (its columns), 2 · the file (.xlsx, .xls or .csv up to
 * 5 MB), the branch whose quantities it sets (the owner picks one), and «ابدأ الاستيراد». Images are added later.
 */
export function ImportUploadDialog({
    branches,
    onClose,
}: {
    branches: NamedRef[];
    onClose: () => void;
}) {
    const { t, i18n } = useTranslation('products');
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

    return (
        <ResultDialog
            title={t('import.title')}
            open
            onOpenChange={(open) => !open && onClose()}
            actions={
                <Button
                    size="xl"
                    disabled={file === null}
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
                    onFilesAccepted={(files) =>
                        form.setData('file', files[0] ?? null)
                    }
                />
            ) : (
                <FileItem
                    name={file.name}
                    state="done"
                    icon={File01Icon}
                    meta={t('import.file_size', {
                        size: formatNumber(
                            Math.ceil(file.size / 1024),
                            i18n.language,
                        ),
                    })}
                    onRemove={() => form.setData('file', null)}
                />
            )}
            {form.errors.file !== undefined && file !== null && (
                <FieldError>{form.errors.file}</FieldError>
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
