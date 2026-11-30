import { PackageIcon, SmartPhone01Icon } from '@hugeicons/core-free-icons';
import { useTranslation } from 'react-i18next';

import { Icon } from '@/components/ui/icon';
import { formatMoney } from '@/lib/format';
import { cn } from '@/lib/utils';

import type { OrderItem } from './types';

/**
 * A line of the order in the side panel (Product Card 334:163, 4148:54395): Surface, 1 px Border/Default, radius 16 (photo 12),
 * px12 py10, gap12; the name, «جوالات · أسود · سعرك 3,750.00 د.ل», the locked customer price (Number/MD) and the
 * «الكمية 1 · فرع قرجي» pill, then the 96 px photo (or the placeholder glyph) at the inline end. A bundle line lists its
 * products; a rejected line says why.
 */
export function OrderItemCard({
    item,
    branch,
    cash,
}: {
    item: OrderItem;
    branch: string;
    cash: boolean;
}) {
    const { t, i18n } = useTranslation('orders');
    const price =
        item.merchant_unit_amount === null
            ? null
            : formatMoney(item.merchant_unit_amount, i18n.language);
    const meta = [item.category, item.options].filter(
        (part): part is string => part !== null && part !== '',
    );
    const rejected = item.status === 'rejected';

    return (
        <article
            className={cn(
                'flex items-center gap-3 rounded-xl border border-border bg-surface px-3 py-2.5',
                rejected && 'opacity-60',
            )}
        >
            <div className="flex min-w-0 flex-1 flex-col items-start gap-1">
                <h3 className="text-sm font-medium text-foreground">
                    {item.name}
                </h3>
                <p className="text-xs text-muted-foreground">
                    {item.is_bundle
                        ? t('panel.item.bundle', {
                              items: item.components
                                  .map((part) => part.name)
                                  .join(' + '),
                          })
                        : price === null
                          ? meta.join(' · ')
                          : t(
                                cash
                                    ? 'panel.item.meta_cash'
                                    : 'panel.item.meta',
                                {
                                    category: meta.join(' · '),
                                    price,
                                },
                            )}
                </p>
                <bdi className="text-base font-medium text-foreground tabular-nums">
                    {formatMoney(item.line_amount, i18n.language)}
                </bdi>
                <span className="rounded-full bg-brand-subtle px-2 py-0.5 text-xs font-bold text-brand-subtle-foreground">
                    {rejected
                        ? t('panel.item.rejected', {
                              reason: t(
                                  `reasons.${item.rejection_reason ?? 'other'}`,
                                  {
                                      defaultValue: t('reasons.other'),
                                  },
                              ),
                          })
                        : t('panel.item.quantity', {
                              quantity: item.quantity,
                              branch,
                          })}
                </span>
            </div>
            <span className="flex size-24 shrink-0 items-center justify-center overflow-hidden rounded-lg bg-surface">
                {item.image === null ? (
                    <Icon
                        icon={item.is_bundle ? PackageIcon : SmartPhone01Icon}
                        size="lg"
                        className="text-icon-secondary"
                    />
                ) : (
                    <img
                        src={item.image}
                        alt=""
                        className="size-full object-contain"
                    />
                )}
            </span>
        </article>
    );
}
