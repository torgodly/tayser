import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { useTranslation } from 'react-i18next';

import type { RejectionReason } from './types';

const ITEM_REASONS: RejectionReason[] = [
    'out_of_stock',
    'defective',
    'no_delivery_area',
];

/**
 * A compact select inside a decision window's row (the product to reject, its reason, the branch to transfer to).
 * `bare` reads as the row's plain Body/MD/Medium value with its chevron (MW-3.2 «رفض جزئي» rows keep their 51 px).
 */
export function OrderSelect({
    label,
    value,
    options,
    onChange,
    bare = false,
}: {
    label: string;
    value: string;
    options: { value: string; label: string }[];
    onChange: (value: string) => void;
    bare?: boolean;
}) {
    return (
        <Select
            items={options}
            value={value}
            onValueChange={(next) => next !== null && onChange(next)}
        >
            <SelectTrigger
                aria-label={label}
                className={
                    bare
                        ? 'h-6.5 min-w-0 gap-1 border-transparent bg-transparent px-1 font-medium shadow-none'
                        : 'min-w-40'
                }
            >
                <SelectValue />
            </SelectTrigger>
            <SelectContent>
                {options.map((option) => (
                    <SelectItem key={option.value} value={option.value}>
                        {option.label}
                    </SelectItem>
                ))}
            </SelectContent>
        </Select>
    );
}

/** «السبب» of a partly rejected product, in Figma's short words («نفد من المخزون»). */
export function ItemReasonSelect({
    value,
    onChange,
}: {
    value: RejectionReason;
    onChange: (reason: RejectionReason) => void;
}) {
    const { t } = useTranslation('orders');

    return (
        <OrderSelect
            bare
            label={t('partial.reason')}
            value={value}
            options={ITEM_REASONS.map((reason) => ({
                value: reason,
                label: t(`partial.reasons.${reason}`),
            }))}
            onChange={(next) => onChange(next as RejectionReason)}
        />
    );
}
