import { Money03Icon } from '@hugeicons/core-free-icons';
import { useState } from 'react';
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

import { groupedAmount, plainAmount } from './amount-input';

/**
 * A dinar amount field (Input Add-on Currency): the amount typed left-to-right with «د.ل» at the end, grouped once the
 * field loses focus; `icon` adds the money-03 glyph at the start (MW-2.1 price), `compact` is the quick edit's 40 px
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
}) {
    const { t, i18n } = useTranslation('products');
    const [editing, setEditing] = useState(false);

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
                value={
                    editing
                        ? value
                        : groupedAmount(value, i18n.language, compact)
                }
                placeholder={placeholder}
                aria-label={label}
                aria-invalid={invalid || undefined}
                aria-describedby={describedBy}
                onFocus={() => setEditing(true)}
                onBlur={() => setEditing(false)}
                onChange={(event) =>
                    onChange(plainAmount(event.currentTarget.value))
                }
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
