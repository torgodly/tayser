import { Money03Icon } from '@hugeicons/core-free-icons';
import { useTranslation } from 'react-i18next';

import { Icon } from '@/components/ui/icon';
import {
    InputGroup,
    InputGroupAddon,
    InputGroupInput,
    InputGroupSeparator,
    InputGroupText,
} from '@/components/ui/input-group';
import { cn } from '@/lib/utils';

import { useAmountField } from './use-amount-field';

/**
 * A dinar amount field (Input Add-on Currency): the amount typed left-to-right with «د.ل» at the end, grouped at rest
 * and selected whole on focus (useAmountField); `icon` adds the money-03 glyph at the start (MW-2.1 price), `compact` is the quick edit's 40 px
 * field (radius 10, Body/MD/Bold value, a 12 px «د.ل» without the divider, 4119:25921).
 */
export function MoneyInput({
    id,
    value,
    onChange,
    icon = false,
    compact = false,
    placeholder,
    invalid = false,
    describedBy,
    label,
    className,
    stepFocus = false,
}: {
    id?: string;
    value: string;
    onChange: (value: string) => void;
    icon?: boolean;
    compact?: boolean;
    placeholder?: string;
    invalid?: boolean;
    describedBy?: string;
    label?: string;
    className?: string;
    /** The field a reopened panel focuses first (DetailSheet `focusTitle` looks for `data-step-focus`). */
    stepFocus?: boolean;
}) {
    const { t, i18n } = useTranslation('products');
    const field = useAmountField({
        value,
        onChange,
        locale: i18n.language,
        compact,
    });

    return (
        <InputGroup
            className={cn(compact && 'h-10 rounded-[10px] px-3', className)}
        >
            {icon && (
                <InputGroupAddon>
                    <Icon icon={Money03Icon} />
                </InputGroupAddon>
            )}
            <InputGroupInput
                id={id}
                dir="ltr"
                inputMode="decimal"
                className={cn('text-start', compact && 'font-bold')}
                placeholder={placeholder}
                aria-label={label}
                aria-invalid={invalid || undefined}
                aria-describedby={describedBy}
                data-step-focus={stepFocus || undefined}
                {...field}
            />
            <InputGroupAddon align="inline-end">
                {!compact && <InputGroupSeparator />}
                <InputGroupText className={cn(compact && 'text-xs')}>
                    {t('currency')}
                </InputGroupText>
            </InputGroupAddon>
        </InputGroup>
    );
}
