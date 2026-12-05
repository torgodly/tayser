import { PackageIcon } from '@hugeicons/core-free-icons';
import { useTranslation } from 'react-i18next';

import { ProductCard } from '@/components/product-card';
import { formatMoney } from '@/lib/format';

import type { OrderItem } from './types';

/**
 * A line of the order in the side panel (Product Card 334:163, 4148:54395): the name, «جوالات · أسود · سعرك 3,750.00
 * د.ل», the locked customer price and the «الكمية 1 · فرع قرجي» pill, then the photo. A bundle line lists its products;
 * a rejected line says why.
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
        <ProductCard
            name={item.name}
            locale={i18n.language}
            amount={item.line_amount}
            image={item.image}
            fallbackIcon={item.is_bundle ? PackageIcon : undefined}
            muted={rejected}
            meta={
                item.is_bundle
                    ? t('panel.item.bundle', {
                          items: item.components
                              .map((part) => part.name)
                              .join(' + '),
                      })
                    : price === null
                      ? meta.join(' · ')
                      : t(cash ? 'panel.item.meta_cash' : 'panel.item.meta', {
                            category: meta.join(' · '),
                            price,
                        })
            }
            tag={
                rejected
                    ? t('panel.item.rejected', {
                          reason: t(
                              `reasons.${item.rejection_reason ?? 'other'}`,
                              { defaultValue: t('reasons.other') },
                          ),
                      })
                    : t('panel.item.quantity', {
                          quantity: item.quantity,
                          branch,
                      })
            }
        />
    );
}
