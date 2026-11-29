import { useTranslation } from 'react-i18next';

import { MoneyText } from '@/components/money-text';
import { formatNumber } from '@/lib/format';
import { cn } from '@/lib/utils';

type PricePairProps = {
    /** Cash price in dirham; omit when the cash switch is off (Cash=Off). */
    cashDirham?: number;
    monthlyDirham: number;
    months: number;
    totalDirham: number;
    className?: string;
};

/**
 * Price Pair · V2 (4010:1667): two tiles, gap12, p16, radius 16, gap4. Cash: 1 px Border/Default, Body/SM/Medium label,
 * Heading/SM price, "مرة وحدة". BNPL: Brand-Subtle with a 2 px Background/Brand border, all Text/Brand: label, the
 * monthly amount "/ شهر", and "12 شهر · الإجمالي …" in Text/Secondary. Cash=Off hides the cash tile.
 */
export function PricePair({
    cashDirham,
    monthlyDirham,
    months,
    totalDirham,
    className,
}: PricePairProps) {
    const { t, i18n } = useTranslation('ui');

    return (
        <div
            data-slot="price-pair"
            className={cn('flex items-stretch gap-3', className)}
        >
            <div className="flex flex-1 flex-col gap-1 rounded-xl border-2 border-primary bg-brand-subtle p-4 text-brand-subtle-foreground">
                <span className="text-xs font-medium">
                    {t('price_pair.bnpl')}
                </span>
                <MoneyText
                    dirham={monthlyDirham}
                    suffix={t('price_pair.per_month')}
                    className="text-lg font-bold"
                />
                <span className="text-xs text-foreground-secondary">
                    {t('price_pair.plan', {
                        months: formatNumber(months, i18n.language),
                    })}
                    {' · '}
                    {t('price_pair.total')} <MoneyText dirham={totalDirham} />
                </span>
            </div>
            {cashDirham !== undefined && (
                <div className="flex flex-1 flex-col gap-1 rounded-xl border border-border p-4">
                    <span className="text-xs font-medium text-foreground-secondary">
                        {t('price_pair.cash')}
                    </span>
                    <MoneyText
                        dirham={cashDirham}
                        className="text-lg font-bold text-foreground"
                    />
                    <span className="text-xs text-muted-foreground">
                        {t('price_pair.once')}
                    </span>
                </div>
            )}
        </div>
    );
}
