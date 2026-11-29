import type { ReactNode } from 'react';
import { useTranslation } from 'react-i18next';

import { MoneyText } from '@/components/money-text';
import { Progress } from '@/components/ui/progress';
import { formatNumber } from '@/lib/format';
import { cn } from '@/lib/utils';

type InstallmentPlanCardProps = {
    title: string;
    /** Plan reference and product ("PL-2041 · غسالة LG 9 كيلو"). */
    subtitle?: string;
    status?: ReactNode;
    monthlyDirham: number;
    months: number;
    paid: number;
    remainingDirham: number;
    /** InstallmentRow list. */
    children?: ReactNode;
    className?: string;
};

/**
 * An installment plan on the web portals (Kit · Installments 334:136, web variant): Card (Border/Default, radius 12,
 * p20) with the title and status, the plan as "12 × 375.00 د.ل", paid progress (Progress md) and the remaining amount,
 * then its Installment Rows.
 */
export function InstallmentPlanCard({
    title,
    subtitle,
    status,
    monthlyDirham,
    months,
    paid,
    remainingDirham,
    children,
    className,
}: InstallmentPlanCardProps) {
    const { t, i18n } = useTranslation('ui');
    const number = (value: number) => formatNumber(value, i18n.language);

    return (
        <section
            data-slot="installment-plan-card"
            className={cn(
                'flex flex-col gap-3 overflow-hidden rounded-lg border border-border bg-surface',
                className,
            )}
        >
            <header className="flex items-start gap-3 px-5 pt-5">
                <div className="flex min-w-0 flex-1 flex-col gap-0.5">
                    <h3 className="text-base font-bold text-foreground">
                        {title}
                    </h3>
                    {subtitle !== undefined && (
                        <p className="text-xs text-muted-foreground">
                            {subtitle}
                        </p>
                    )}
                </div>
                {status}
            </header>
            <div className="flex flex-col gap-2 px-5">
                <p className="text-sm text-foreground-secondary">
                    <bdi className="text-lg font-bold text-foreground tabular-nums">
                        {number(months)} × <MoneyText dirham={monthlyDirham} />
                    </bdi>
                </p>
                <Progress
                    value={(paid / Math.max(months, 1)) * 100}
                    aria-label={t('installments.progress', {
                        paid: number(paid),
                        total: number(months),
                    })}
                />
                <div className="flex items-center justify-between gap-2 text-xs text-muted-foreground">
                    <span>
                        {t('installments.paid', {
                            paid: number(paid),
                            total: number(months),
                        })}
                    </span>
                    <span>
                        {t('installments.remaining')}{' '}
                        <MoneyText
                            dirham={remainingDirham}
                            className="font-medium text-foreground"
                        />
                    </span>
                </div>
            </div>
            {children !== undefined && (
                <div className="flex flex-col border-t border-border-subtle">
                    {children}
                </div>
            )}
        </section>
    );
}
