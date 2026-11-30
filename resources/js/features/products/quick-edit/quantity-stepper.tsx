import { MinusSignIcon, PlusSignIcon } from '@hugeicons/core-free-icons';
import { useTranslation } from 'react-i18next';

import { Button } from '@/components/ui/button';
import { Icon } from '@/components/ui/icon';
import { formatNumber } from '@/lib/format';

/**
 * The quick edit's quantity stepper (MW-2.0 4119:25763): an outlined box, − and + around the count. It never goes
 * below what orders already reserved; `disabled` when the actor may not change this branch's stock.
 */
export function QuantityStepper({
    value,
    min,
    label,
    disabled = false,
    onChange,
}: {
    value: number;
    min: number;
    label: string;
    disabled?: boolean;
    onChange: (value: number) => void;
}) {
    const { t, i18n } = useTranslation('products');

    return (
        <div
            role="group"
            aria-label={t('quick.quantity_of', { label })}
            className="flex h-10 shrink-0 items-center gap-1 rounded-lg border border-border bg-surface px-1"
        >
            <Button
                variant="ghost"
                size="icon-sm"
                aria-label={t('quick.increase', { label })}
                disabled={disabled}
                onClick={() => onChange(value + 1)}
            >
                <Icon icon={PlusSignIcon} size={18} />
            </Button>
            <output
                aria-live="polite"
                className="min-w-6 text-center text-base font-bold tabular-nums"
            >
                {formatNumber(value, i18n.language)}
            </output>
            <Button
                variant="ghost"
                size="icon-sm"
                aria-label={t('quick.decrease', { label })}
                disabled={disabled || value <= min}
                onClick={() => onChange(Math.max(min, value - 1))}
            >
                <Icon icon={MinusSignIcon} size={18} />
            </Button>
        </div>
    );
}
