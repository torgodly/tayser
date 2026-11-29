import { useTranslation } from 'react-i18next';

import { formatDate, formatNumber, formatPercent } from '@/lib/format';
import { cn } from '@/lib/utils';

import { HomeCard } from './home-card';
import type { HomeSales } from './types';

const dots = ['bg-primary', 'bg-info', 'bg-warning'] as const;

/**
 * «الأكثر طلباً» (MW-1.0 4103:40224): the three products ordered most this month as Legend Rows (468:296): tone dot,
 * name, quantity (Body/SM/Bold) and share (Body/SM/Medium tertiary), then the rest in Muted.
 */
export function HomeTopProducts({
    sales,
    month,
}: {
    sales: HomeSales;
    month: string;
}) {
    const { t, i18n } = useTranslation('home');
    const locale = i18n.language;
    const rows = [
        ...sales.top_products.map((product, index) => ({
            name: product.name,
            quantity: product.quantity,
            dot: dots[index] ?? 'bg-muted',
        })),
        ...(sales.other_quantity > 0
            ? [
                  {
                      name: t('top.others'),
                      quantity: sales.other_quantity,
                      dot: 'bg-border',
                  },
              ]
            : []),
    ];
    const total = rows.reduce((sum, row) => sum + row.quantity, 0);

    return (
        <HomeCard
            title={t('top.title')}
            sub={formatDate(month, locale, { month: 'long' })}
            className="gap-3 lg:w-90 lg:shrink-0"
        >
            {rows.length === 0 ? (
                <p className="text-sm text-muted-foreground">
                    {t('top.empty')}
                </p>
            ) : (
                <ul className="flex flex-col gap-3">
                    {rows.map((row) => (
                        <li
                            key={row.name}
                            className="flex items-center gap-2 text-xs"
                        >
                            <span
                                aria-hidden="true"
                                className={cn(
                                    'size-2 shrink-0 rounded-full',
                                    row.dot,
                                )}
                            />
                            <span className="min-w-0 flex-1 truncate font-medium text-foreground-secondary">
                                <bdi>{row.name}</bdi>
                            </span>
                            <span className="font-bold text-foreground tabular-nums">
                                {formatNumber(row.quantity, locale)}
                            </span>
                            <span className="w-9 text-end font-medium text-muted-foreground tabular-nums">
                                {formatPercent(
                                    (row.quantity / total) * 100,
                                    locale,
                                )}
                            </span>
                        </li>
                    ))}
                </ul>
            )}
        </HomeCard>
    );
}
