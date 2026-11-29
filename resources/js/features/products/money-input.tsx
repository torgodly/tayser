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

/**
 * A dinar amount field (Input Add-on Currency): the amount typed left-to-right with «د.ل» at the end; `icon` adds the
 * money-03 glyph at the start (the MW-2.1 price field). The value is the plain dinar string the server parses.
 */
export function MoneyInput({
    id,
    value,
    onChange,
    icon = false,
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
    placeholder?: string;
    invalid?: boolean;
    describedBy?: string;
    label?: string;
    className?: string;
}) {
    const { t } = useTranslation('products');

    return (
        <InputGroup className={className}>
            {icon && (
                <InputGroupAddon>
                    <Icon icon={Money03Icon} />
                </InputGroupAddon>
            )}
            <InputGroupInput
                id={id}
                dir="ltr"
                inputMode="decimal"
                className="text-start"
                value={value}
                placeholder={placeholder}
                aria-label={label}
                aria-invalid={invalid || undefined}
                aria-describedby={describedBy}
                onChange={(event) =>
                    onChange(event.currentTarget.value.replace(/[^\d.,]/g, ''))
                }
            />
            <InputGroupAddon align="inline-end">
                <InputGroupSeparator />
                <InputGroupText>{t('currency')}</InputGroupText>
            </InputGroupAddon>
        </InputGroup>
    );
}
