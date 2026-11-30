import {
    PencilEdit01Icon,
    SentIcon,
    ViewIcon,
} from '@hugeicons/core-free-icons';
import { useTranslation } from 'react-i18next';

import { Button } from '@/components/ui/button';
import { Icon } from '@/components/ui/icon';
import { formatNumber } from '@/lib/format';

import type { ProductRow } from './types';

export type BulkKind = 'publish' | 'show' | 'hide' | 'price';

/**
 * The selection bar (MW-2.0 4103:41386): Background/Brand-Subtle, px20 py8; «3 محددة» and «إلغاء التحديد» at the
 * start, the bulk actions (outline sm) at the end: «نشر» for selected drafts (those with an image go out),
 * «إظهار» for products the store hid, «إخفاء» (the store's own hide, not an archive) and «تعديل السعر».
 */
export function BulkBar({
    rows,
    onClear,
    onAction,
}: {
    rows: ProductRow[];
    onClear: () => void;
    onAction: (action: BulkKind) => void;
}) {
    const { t, i18n } = useTranslation('products');
    const live = rows.filter((row) => row.status !== 'archived');
    const actions: { kind: BulkKind; icon: typeof ViewIcon; shown: boolean }[] =
        [
            {
                kind: 'publish',
                icon: SentIcon,
                shown: rows.some((row) => row.status === 'draft'),
            },
            {
                kind: 'show',
                icon: ViewIcon,
                shown: live.some((row) => row.hidden_by_store),
            },
            {
                kind: 'hide',
                icon: ViewIcon,
                shown: live.some((row) => !row.hidden_by_store),
            },
            { kind: 'price', icon: PencilEdit01Icon, shown: live.length > 0 },
        ];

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
                    count: rows.length,
                    formatted: formatNumber(rows.length, i18n.language),
                })}
            </p>
            <Button variant="ghost" size="sm" onClick={onClear}>
                {t('bulk.clear')}
            </Button>
            <span className="flex-1" />
            {actions
                .filter((action) => action.shown)
                .map((action) => (
                    <Button
                        key={action.kind}
                        variant="outline"
                        size="sm"
                        onClick={() => onAction(action.kind)}
                    >
                        {t(`bulk.${action.kind}`)}
                        <Icon icon={action.icon} />
                    </Button>
                ))}
        </div>
    );
}
