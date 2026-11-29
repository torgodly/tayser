import { PackageIcon } from '@hugeicons/core-free-icons';
import { useTranslation } from 'react-i18next';

import { MoneyText } from '@/components/money-text';
import { Badge } from '@/components/ui/badge';
import { Icon } from '@/components/ui/icon';
import { formatNumber } from '@/lib/format';

/** A product in the seller's cart, as edited on the page before it is sent. */
export type CartItem = {
    variant: string;
    name: string;
    options: string | null;
    sku: string | null;
    category: string | null;
    /** The product's first photo (merchant.products.images.show), null without one. */
    image: string | null;
    unit_amount: number;
    quantity: number;
    available: number | null;
};

/**
 * One product in the cart (MW-1.2 4113:18228): Shell/Card, radius 16, px12 py10, gap 12; the 96 px product photo
 * (radius 12) at the inline end, then the name and options (Body/MD/Medium, whole), «جوالات · SKU …», the installment
 * price (Body/LG/Medium) and the 12/18 Bold badge «مؤهل للتقسيط · المخزون N». As drawn there is no stepper: scanning
 * or adding the product again raises its quantity, shown in the badge.
 */
export function CartLineCard({ item }: { item: CartItem }) {
    const { t, i18n } = useTranslation('sales');
    const title = [item.name, item.options].filter(Boolean).join(' · ');

    return (
        <li className="flex items-center gap-3 rounded-xl border border-shell-card-border bg-shell-card px-3 py-2.5">
            {item.image === null ? (
                <span
                    aria-hidden="true"
                    className="flex size-24 shrink-0 items-center justify-center rounded-lg bg-subtle text-icon-secondary"
                >
                    <Icon icon={PackageIcon} size="lg" />
                </span>
            ) : (
                <img
                    src={item.image}
                    alt=""
                    className="size-24 shrink-0 rounded-lg object-contain"
                />
            )}
            <div className="flex min-w-0 flex-1 flex-col gap-0.5">
                <bdi className="text-sm font-medium text-foreground">
                    {title}
                </bdi>
                <span className="text-xs text-muted-foreground">
                    <bdi>
                        {[
                            item.category,
                            item.sku === null
                                ? null
                                : t('cart.sku', { sku: item.sku }),
                        ]
                            .filter(Boolean)
                            .join(' · ')}
                    </bdi>
                </span>
                <MoneyText
                    dirham={item.unit_amount * item.quantity}
                    className="text-base font-medium text-foreground"
                />
                {item.available !== null && (
                    <Badge
                        tone="success"
                        className="mt-0.5 h-auto self-start px-2 py-0.5 text-xs font-bold"
                    >
                        {item.quantity > 1
                            ? t('cart.eligible_quantity', {
                                  count: item.available,
                                  quantity: formatNumber(
                                      item.quantity,
                                      i18n.language,
                                  ),
                              })
                            : t('cart.eligible', { count: item.available })}
                    </Badge>
                )}
            </div>
        </li>
    );
}
