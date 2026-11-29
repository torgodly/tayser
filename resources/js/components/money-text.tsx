import { useTranslation } from 'react-i18next';

import { formatMoney, formatNumber } from '@/lib/format';
import { cn } from '@/lib/utils';

type MoneyTextProps = {
    /** Integer dirham (ADR 0002). */
    dirham: number;
    /** "/ شهر" style suffix (Price Pair BNPL "375.00 د.ل / شهر"). */
    suffix?: string;
    className?: string;
};

/**
 * An amount as the design writes it ("4,500.00 د.ل"): Latin digits, two decimals, the currency suffix, kept
 * left-to-right inside Arabic text and tabular for columns (Number/* styles come from the caller's text classes).
 */
export function MoneyText({ dirham, suffix, className }: MoneyTextProps) {
    const { i18n } = useTranslation();

    return (
        <bdi className={cn('whitespace-nowrap tabular-nums', className)}>
            {formatMoney(dirham, i18n.language)}
            {suffix !== undefined && ` ${suffix}`}
        </bdi>
    );
}

/** Table Cell Type=Amount (320:337 / 2110:586): Number/SM (14/22 · 500) at the inline end, with an optional sub line. */
export function AmountCell({
    dirham,
    sub,
    className,
}: {
    dirham: number;
    sub?: string;
    className?: string;
}) {
    return (
        <span className={cn('flex flex-col items-end text-end', className)}>
            <MoneyText
                dirham={dirham}
                className="text-sm font-medium text-foreground"
            />
            {sub !== undefined && (
                <span className="text-xs text-muted-foreground">{sub}</span>
            )}
        </span>
    );
}

/** A count or plain number cell (Latin digits, tabular, inline end). */
export function NumberCell({
    value,
    className,
}: {
    value: number;
    className?: string;
}) {
    const { i18n } = useTranslation();

    return (
        <span
            className={cn(
                'block text-end text-sm font-medium text-foreground tabular-nums',
                className,
            )}
        >
            {formatNumber(value, i18n.language)}
        </span>
    );
}
