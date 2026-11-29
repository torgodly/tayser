import { ArrowLeft01Icon } from '@hugeicons/core-free-icons';
import { Link } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { useTranslation } from 'react-i18next';

import { Icon, type IconProps } from '@/components/ui/icon';
import { formatNumber } from '@/lib/format';
import merchant from '@/routes/merchant';

import type { HomeOrderRow } from './types';

const HOUR = 3_600_000;

/**
 * One section of the offline window (4113:18031): a Heading/SM title with an optional link, then the orders in one
 * rounded Surface/Subtle card (rows divided, 20 px glyph, product over «الزبون · الحالة · المرجع», chevron).
 */
export function OfflineOrderList({
    title,
    icon,
    rows,
    action,
}: {
    title: string;
    icon: IconProps['icon'];
    rows: HomeOrderRow[];
    action?: ReactNode;
}) {
    const { t, i18n } = useTranslation('home');
    const detail = (row: HomeOrderRow) =>
        row.respond_by === null
            ? t('offline.ready_detail')
            : t('offline.respond_within', {
                  hours: formatNumber(
                      Math.max(
                          1,
                          Math.ceil(
                              (new Date(row.respond_by).getTime() -
                                  Date.now()) /
                                  HOUR,
                          ),
                      ),
                      i18n.language,
                  ),
              });

    return (
        <section aria-label={title} className="flex flex-col gap-3 pt-2">
            <div className="flex items-center justify-between gap-2">
                <h3 className="text-base font-bold text-foreground">{title}</h3>
                {action}
            </div>
            <ul className="divide-y divide-border-subtle overflow-hidden rounded-xl bg-subtle">
                {rows.map((row) => (
                    <li key={row.public_id}>
                        <Link
                            href={merchant.orders.url({
                                query: { order: row.public_id },
                            })}
                            className="flex items-center gap-3 px-4 py-3 outline-none hover:bg-nav-hover focus-visible:shadow-focus"
                        >
                            <Icon
                                icon={icon}
                                size="md"
                                className="shrink-0 text-icon"
                            />
                            <span className="flex min-w-0 flex-1 flex-col gap-0.5">
                                <bdi className="truncate text-sm font-bold text-foreground">
                                    {row.product}
                                </bdi>
                                <span className="truncate text-2xs text-muted-foreground">
                                    {[row.customer, detail(row), row.reference]
                                        .filter(Boolean)
                                        .join(' · ')}
                                </span>
                            </span>
                            <Icon
                                icon={ArrowLeft01Icon}
                                size="sm"
                                className="shrink-0 text-icon-secondary ltr:rotate-180 rtl:rotate-0"
                            />
                        </Link>
                    </li>
                ))}
            </ul>
        </section>
    );
}
