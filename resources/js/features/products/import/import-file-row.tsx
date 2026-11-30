import { CheckmarkCircle02Icon } from '@hugeicons/core-free-icons';
import { useTranslation } from 'react-i18next';

import { FormMessage } from '@/components/form-message';
import { Button } from '@/components/ui/button';
import { Icon } from '@/components/ui/icon';
import { Spinner } from '@/components/ui/spinner';
import { formatNumber } from '@/lib/format';

/** What the server read in a picked file (CountProductImportRows), before anything is imported. */
export type ImportRowCount = {
    rows: number;
    failure_reason: string | null;
    failure: string | null;
};

/**
 * The chosen file in «استيراد من Excel» (MW-2.3 4133:45886): a Background/Subtle row with the checkmark tile, the file
 * name, «50 سطراً · 86 ك.ب» and «إعادة» to pick another file. A file the import would refuse whole says why here.
 */
export function ImportFileRow({
    file,
    count,
    counting,
    onReplace,
}: {
    file: File;
    count: ImportRowCount | null;
    counting: boolean;
    onReplace: () => void;
}) {
    const { t, i18n } = useTranslation('products');
    const size = t('import.file_size', {
        size: formatNumber(Math.ceil(file.size / 1024), i18n.language),
    });
    const meta =
        count === null || count.failure_reason !== null
            ? size
            : [
                  t('import.rows', {
                      count: count.rows,
                      formatted: formatNumber(count.rows, i18n.language),
                  }),
                  size,
              ].join(' · ');

    return (
        <div className="flex flex-col gap-2">
            <div className="flex items-center gap-3 rounded-xl bg-subtle p-3">
                <span className="flex size-10 shrink-0 items-center justify-center rounded-lg bg-surface text-icon-brand">
                    {counting ? (
                        <Spinner />
                    ) : (
                        <Icon icon={CheckmarkCircle02Icon} size="md" />
                    )}
                </span>
                <span className="flex min-w-0 flex-1 flex-col gap-0.5">
                    <bdi className="truncate text-sm font-bold text-foreground">
                        {file.name}
                    </bdi>
                    <span className="text-xs text-brand-subtle-foreground">
                        {meta}
                    </span>
                </span>
                <Button variant="outline" size="sm" onClick={onReplace}>
                    {t('import.replace')}
                </Button>
            </div>
            {count !== null && count.failure !== null && (
                <FormMessage>{count.failure}</FormMessage>
            )}
        </div>
    );
}
