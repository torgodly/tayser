import {
    Delete02Icon,
    MinusSignIcon,
    PackageIcon,
    PlusSignIcon,
} from '@hugeicons/core-free-icons';
import { useTranslation } from 'react-i18next';

import { IconButton } from '@/components/icon-button';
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
    unit_amount: number;
    quantity: number;
    available: number | null;
};

type CartLineCardProps = {
    item: CartItem;
    onQuantity: (quantity: number) => void;
};

/**
 * One product in the cart (MW-1.2 4113:18228): the product box, name and options, SKU and category, the installment
 * price and «مؤهل للتقسيط · المخزون N», with quantity steps and remove.
 */
export function CartLineCard({ item, onQuantity }: CartLineCardProps) {
    const { t, i18n } = useTranslation('sales');
    const title = [item.name, item.options].filter(Boolean).join(' · ');
    const max = item.available ?? Number.POSITIVE_INFINITY;

    return (
        <li className="flex gap-3 rounded-2xl border border-shell-card-border bg-shell-card p-3.5">
            <span
                aria-hidden="true"
                className="flex size-16 shrink-0 items-center justify-center rounded-xl bg-subtle text-icon-secondary"
            >
                <Icon icon={PackageIcon} size="lg" />
            </span>
            <div className="flex min-w-0 flex-1 flex-col gap-0.5">
                <bdi className="truncate text-sm font-bold text-foreground">
                    {title}
                </bdi>
                <span className="truncate text-xs text-muted-foreground">
                    <bdi>
                        {[item.category, item.sku].filter(Boolean).join(' · ')}
                    </bdi>
                </span>
                <MoneyText
                    dirham={item.unit_amount * item.quantity}
                    className="text-base font-bold text-foreground"
                />
                {item.available !== null && (
                    <Badge tone="success" size="sm" className="mt-0.5">
                        {t('cart.eligible', { count: item.available })}
                    </Badge>
                )}
            </div>
            <div className="flex shrink-0 flex-col items-end justify-between gap-2">
                <IconButton
                    icon={Delete02Icon}
                    variant="ghost"
                    size="sm"
                    label={t('cart.remove', { name: item.name })}
                    onClick={() => onQuantity(0)}
                />
                <div className="flex items-center gap-1.5">
                    <IconButton
                        icon={MinusSignIcon}
                        variant="outline"
                        size="sm"
                        label={t('cart.decrease', { name: item.name })}
                        disabled={item.quantity <= 1}
                        onClick={() => onQuantity(item.quantity - 1)}
                    />
                    <span
                        aria-label={t('cart.quantity')}
                        className="min-w-5 text-center text-sm font-bold tabular-nums"
                    >
                        {formatNumber(item.quantity, i18n.language)}
                    </span>
                    <IconButton
                        icon={PlusSignIcon}
                        variant="outline"
                        size="sm"
                        label={t('cart.increase', { name: item.name })}
                        disabled={item.quantity >= max}
                        onClick={() => onQuantity(item.quantity + 1)}
                    />
                </div>
            </div>
        </li>
    );
}
