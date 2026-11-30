import { useTranslation } from 'react-i18next';

import { formatNumber } from '@/lib/format';
import { cn } from '@/lib/utils';

import { MoneyInput } from '../money-input';
import { QuantityStepper } from './quantity-stepper';

/**
 * One variant in «تعديل سريع» (4119:25921): Background/Subtle row, radius 12; the options (Body/MD/Medium) over
 * «متوفر» (Text/Secondary) or «نفد» (Text/Warning) with the reserved pieces, then the 96 px price field and the
 * stepper. The stepper counts the pieces in the branch («في المخزن»), reservations included, so it never goes below
 * them; the list and the edit panel show what is left for sale.
 */
export function QuickEditLine({
    id,
    focusPrice = false,
    label,
    price,
    quantity,
    reserved,
    canStock,
    onPrice,
    onQuantity,
}: {
    id: string;
    /** Focus the price when the panel opens (back from «تعديل السعر»). */
    focusPrice?: boolean;
    label: string;
    price: string;
    quantity: number;
    reserved: number;
    canStock: boolean;
    onPrice: (value: string) => void;
    onQuantity: (value: number) => void;
}) {
    const { t, i18n } = useTranslation('products');
    const available = quantity - reserved > 0;
    const status = [
        t(available ? 'quick.in_stock' : 'quick.sold_out'),
        reserved > 0
            ? t('quick.reserved', {
                  count: reserved,
                  formatted: formatNumber(reserved, i18n.language),
              })
            : null,
    ]
        .filter((part) => part !== null)
        .join(' · ');

    return (
        <li className="flex flex-wrap items-center gap-3 rounded-xl bg-subtle px-2.5 py-2.5">
            <span className="flex min-w-0 flex-1 flex-col gap-0.5 ps-1">
                <bdi className="truncate text-sm font-medium text-foreground">
                    {label}
                </bdi>
                <span
                    className={cn(
                        'text-xs',
                        available
                            ? 'text-foreground-secondary'
                            : 'text-warning-subtle-foreground',
                    )}
                >
                    {status}
                </span>
            </span>
            <MoneyInput
                id={id}
                stepFocus={focusPrice}
                value={price}
                onChange={onPrice}
                label={t('quick.price_of', { label })}
                compact
                className="w-24"
            />
            <QuantityStepper
                value={quantity}
                min={reserved}
                label={label}
                disabled={!canStock}
                onChange={onQuantity}
            />
        </li>
    );
}
