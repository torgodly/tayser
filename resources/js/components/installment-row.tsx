import { useTranslation } from 'react-i18next';

import { MoneyText } from '@/components/money-text';
import { Badge, BadgeDot } from '@/components/ui/badge';
import { formatNumber } from '@/lib/format';
import { cn } from '@/lib/utils';

export type InstallmentRowStatus = 'paid' | 'due_soon' | 'upcoming' | 'overdue';

const tones = {
    paid: {
        badge: 'success',
        index: 'bg-success-subtle text-success-subtle-foreground',
    },
    due_soon: {
        badge: 'warning',
        index: 'bg-warning-subtle text-warning-subtle-foreground',
    },
    upcoming: { badge: 'neutral', index: 'bg-muted text-foreground-secondary' },
    overdue: {
        badge: 'danger',
        index: 'bg-destructive-subtle text-destructive-subtle-foreground',
    },
} as const;

type InstallmentRowProps = {
    status: InstallmentRowStatus;
    /** 1-based installment number and the plan length ("القسط 4 من 12"). */
    number: number;
    total: number;
    /** Due date, already formatted ("22 أكتوبر 2026"). */
    date: string;
    dirham: number;
    /** Badge text ("بعد 3 أيام", "مدفوع", "متأخر 5 أيام"). */
    note: string;
    className?: string;
};

/**
 * Installment Row (334:212): px16, py14, gap12, Surface with a Border/Subtle line; a 36 px tone circle with the number,
 * the date (Body/MD/Medium) over "القسط n من N" (Body/SM/Regular Text/Tertiary), and at the inline end the amount
 * (Number/MD) over a md subtle badge with a dot. Paid = success, Due soon = warning, Upcoming = neutral, Overdue = danger.
 */
export function InstallmentRow({
    status,
    number,
    total,
    date,
    dirham,
    note,
    className,
}: InstallmentRowProps) {
    const { t, i18n } = useTranslation('ui');
    const tone = tones[status];

    return (
        <div
            data-slot="installment-row"
            className={cn(
                'flex items-center gap-3 border-b border-border-subtle bg-surface px-4 py-3.5',
                className,
            )}
        >
            <span
                className={cn(
                    'flex size-9 shrink-0 items-center justify-center rounded-full text-sm font-bold tabular-nums',
                    tone.index,
                )}
            >
                {formatNumber(number, i18n.language)}
            </span>
            <span className="flex min-w-0 flex-1 flex-col gap-0.5">
                <span className="text-sm font-medium text-foreground">
                    {date}
                </span>
                <span className="text-xs text-muted-foreground">
                    {t('installments.of', {
                        number: formatNumber(number, i18n.language),
                        total: formatNumber(total, i18n.language),
                    })}
                </span>
            </span>
            <span className="flex shrink-0 flex-col items-end gap-1">
                <MoneyText
                    dirham={dirham}
                    className="text-base font-medium text-foreground"
                />
                <Badge tone={tone.badge}>
                    <BadgeDot />
                    {note}
                </Badge>
            </span>
        </div>
    );
}
