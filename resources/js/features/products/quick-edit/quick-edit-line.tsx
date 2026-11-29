import { useTranslation } from 'react-i18next';

import { cn } from '@/lib/utils';

import { MoneyInput } from '../money-input';
import { QuantityStepper } from './quantity-stepper';

/**
 * One variant in «تعديل سريع» (4119:25763): Background/Subtle row, radius 12; the options and «متوفر» / «نفد» at
 * the start, then the price field and the quantity stepper for the chosen branch.
 */
export function QuickEditLine({
    label,
    price,
    quantity,
    reserved,
    canStock,
    onPrice,
    onQuantity,
}: {
    label: string;
    price: string;
    quantity: number;
    reserved: number;
    canStock: boolean;
    onPrice: (value: string) => void;
    onQuantity: (value: number) => void;
}) {
    const { t } = useTranslation('products');
    const available = quantity - reserved > 0;

    return (
        <li className="flex flex-wrap items-center gap-3 rounded-xl bg-subtle px-2.5 py-2.5">
            <span className="flex min-w-0 flex-1 flex-col gap-0.5 ps-1">
                <span className="truncate text-sm font-bold text-foreground">
                    {label}
                </span>
                <span
                    className={cn(
                        'text-xs',
                        available
                            ? 'text-muted-foreground'
                            : 'text-destructive-subtle-foreground',
                    )}
                >
                    {t(available ? 'quick.in_stock' : 'quick.sold_out')}
                </span>
            </span>
            <MoneyInput
                value={price}
                onChange={onPrice}
                label={t('quick.price_of', { label })}
                className="w-32"
            />
            <QuantityStepper
                value={quantity}
                min={reserved}
                label={t('quick.quantity_of', { label })}
                disabled={!canStock}
                onChange={onQuantity}
            />
        </li>
    );
}
