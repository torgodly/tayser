import { ArrowDown01Icon } from '@hugeicons/core-free-icons';
import { useTranslation } from 'react-i18next';

import { Field, FieldError, FieldLabel } from '@/components/ui/field';
import { Icon } from '@/components/ui/icon';
import {
    InputGroup,
    InputGroupAddon,
    InputGroupInput,
    InputGroupSeparator,
    InputGroupText,
} from '@/components/ui/input-group';

/**
 * The customer's number in «ربط الزبون · رقم الهاتف» (4113:18709): «+218» at the inline end, the number left to
 * right, and the Arabic field error under it (the form does its own check, never the browser's English bubble).
 */
export function LinkPhoneField({
    id,
    value,
    error,
    onChange,
}: {
    id: string;
    value: string;
    error?: string;
    onChange: (value: string) => void;
}) {
    const { t } = useTranslation('sales');

    return (
        <Field invalid={error !== undefined}>
            <FieldLabel htmlFor={id} required>
                {t('link.phone_label')}
            </FieldLabel>
            <InputGroup>
                <InputGroupInput
                    id={id}
                    name="phone"
                    type="tel"
                    dir="ltr"
                    inputMode="tel"
                    autoComplete="off"
                    autoFocus
                    aria-required
                    value={value}
                    onChange={(event) => onChange(event.target.value)}
                    aria-invalid={error !== undefined || undefined}
                />
                <InputGroupAddon align="inline-end">
                    <InputGroupSeparator />
                    <InputGroupText
                        dir="ltr"
                        className="gap-2 font-medium text-foreground"
                    >
                        {t('link.country_code')}
                        <Icon
                            icon={ArrowDown01Icon}
                            size="xs"
                            className="text-icon-secondary"
                        />
                    </InputGroupText>
                </InputGroupAddon>
            </InputGroup>
            {error !== undefined && <FieldError>{error}</FieldError>}
        </Field>
    );
}
