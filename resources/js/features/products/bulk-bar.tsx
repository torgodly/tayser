import { PencilEdit01Icon, ViewIcon } from '@hugeicons/core-free-icons';
import { useTranslation } from 'react-i18next';

import { Button } from '@/components/ui/button';
import { Icon } from '@/components/ui/icon';
import { formatNumber } from '@/lib/format';

/**
 * The selection bar (MW-2.0 4103:41386): Background/Brand-Subtle, px20 py8; «3 محددة» and «إلغاء التحديد» at the
 * start, the bulk actions «إخفاء» and «تعديل السعر» (outline sm) at the end.
 */
export function BulkBar({
    count,
    onClear,
    onHide,
    onPrice,
}: {
    count: number;
    onClear: () => void;
    onHide: () => void;
    onPrice: () => void;
}) {
    const { t, i18n } = useTranslation('products');

    return (
        <div
            role="region"
            aria-label={t('bulk.label')}
            className="flex flex-wrap items-center gap-2 border-b border-border-subtle bg-brand-subtle px-5 py-2"
        >
            <p
                aria-live="polite"
                className="text-sm font-bold text-brand-subtle-foreground"
            >
                {t('bulk.selected', {
                    count,
                    formatted: formatNumber(count, i18n.language),
                })}
            </p>
            <Button variant="ghost" size="sm" onClick={onClear}>
                {t('bulk.clear')}
            </Button>
            <span className="flex-1" />
            <Button variant="outline" size="sm" onClick={onHide}>
                <Icon icon={ViewIcon} />
                {t('bulk.hide')}
            </Button>
            <Button variant="outline" size="sm" onClick={onPrice}>
                <Icon icon={PencilEdit01Icon} />
                {t('bulk.price')}
            </Button>
        </div>
    );
}
