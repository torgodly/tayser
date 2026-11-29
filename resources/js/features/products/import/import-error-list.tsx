import { CancelCircleIcon } from '@hugeicons/core-free-icons';
import { useTranslation } from 'react-i18next';

import { Icon } from '@/components/ui/icon';
import { formatNumber } from '@/lib/format';

import type { ProductImport } from '../types';

/**
 * «الأسطر التي فيها أخطاء» (MW-2.3 4119:26732): a Background/Subtle list, radius 16, scrolling past a few rows; each
 * row number in Body/MD/Bold with its reasons after a cancel-circle.
 */
export function ImportErrorList({
    rows,
}: {
    rows: ProductImport['row_errors'];
}) {
    const { t, i18n } = useTranslation('products');

    return (
        <section
            aria-labelledby="import-errors"
            className="flex flex-col gap-3"
        >
            <h3
                id="import-errors"
                className="text-base font-bold text-foreground"
            >
                {t('import.error_rows')}
            </h3>
            <ul className="flex max-h-56 flex-col overflow-y-auto rounded-2xl bg-subtle">
                {rows.map((row) => (
                    <li
                        key={row.row}
                        className="flex items-center gap-3 border-b border-border-subtle px-4 py-3 last:border-b-0"
                    >
                        <Icon
                            icon={CancelCircleIcon}
                            size="md"
                            className="text-icon-secondary"
                        />
                        <span className="flex flex-1 flex-col gap-0.5">
                            <span className="text-sm font-bold text-foreground">
                                {t('import.row', {
                                    row: formatNumber(row.row, i18n.language),
                                })}
                                {row.name !== null && (
                                    <span className="ms-2 font-medium text-foreground-secondary">
                                        {row.name}
                                    </span>
                                )}
                            </span>
                            <span className="text-xs text-muted-foreground">
                                {row.messages.join(' · ')}
                            </span>
                        </span>
                    </li>
                ))}
            </ul>
        </section>
    );
}
