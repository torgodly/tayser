import { PrinterIcon } from '@hugeicons/core-free-icons';
import { createPortal } from 'react-dom';
import { useTranslation } from 'react-i18next';

import { Button } from '@/components/ui/button';
import { Icon } from '@/components/ui/icon';
import { formatNumber } from '@/lib/format';

import { SaleReceipts } from './sale-receipts';
import type { SaleRow } from './types';

/**
 * The bulk bar over the sales table (MW-1.2 4103:43817): Brand/Subtle, «2 محددة» and «إلغاء التحديد» at the start,
 * «طباعة إيصالات التسليم» at the end (prints one receipt per selected sale, nothing else on the page).
 */
export function SalesBulkBar({
    selected,
    onClear,
}: {
    selected: SaleRow[];
    onClear: () => void;
}) {
    const { t, i18n } = useTranslation('sales');
    const print = () => {
        document.documentElement.dataset.printing = 'receipts';
        window.print();
        delete document.documentElement.dataset.printing;
    };

    return (
        <div
            role="region"
            aria-label={t('bulk.label')}
            className="flex flex-wrap items-center gap-3 border-b border-border-subtle bg-brand-subtle px-5 py-2.5"
        >
            <p
                className="text-sm font-bold text-brand-subtle-foreground"
                aria-live="polite"
            >
                {t('bulk.selected', {
                    count: selected.length,
                    formatted: formatNumber(selected.length, i18n.language),
                })}
            </p>
            <button
                type="button"
                onClick={onClear}
                className="rounded-xs text-xs font-medium text-foreground-secondary outline-none hover:underline focus-visible:shadow-focus"
            >
                {t('bulk.clear')}
            </button>
            <span className="flex-1" />
            <Button variant="outline" size="sm" onClick={print}>
                <Icon icon={PrinterIcon} />
                {t('bulk.print')}
            </Button>
            {createPortal(<SaleReceipts sales={selected} />, document.body)}
        </div>
    );
}
