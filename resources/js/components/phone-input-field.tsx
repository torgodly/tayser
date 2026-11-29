import { ArrowDown01Icon, CallIcon } from '@hugeicons/core-free-icons';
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

type PhoneInputFieldProps = {
    label: string;
    error?: string;
    /** Marks the field invalid when its message is shown elsewhere (the sign-in refusal line). */
    invalid?: boolean;
    defaultValue?: string;
    name?: string;
    autoComplete?: 'username' | 'tel';
};

/**
 * A Libyan mobile number (Input md with the Phone add-on, 305:539): the call icon at the start, the number typed in
 * any notation (left to right), and the fixed «+218 ⌄» country code behind a divider at the end.
 */
export function PhoneInputField({
    label,
    error,
    invalid = false,
    defaultValue,
    name = 'phone',
    autoComplete = 'username',
}: PhoneInputFieldProps) {
    const { t } = useTranslation('auth');

    return (
        <Field invalid={error !== undefined || invalid}>
            <FieldLabel htmlFor={name}>{label}</FieldLabel>
            <InputGroup>
                <InputGroupAddon>
                    <Icon icon={CallIcon} />
                </InputGroupAddon>
                <InputGroupInput
                    id={name}
                    name={name}
                    type="tel"
                    dir="ltr"
                    inputMode="tel"
                    autoComplete={autoComplete}
                    placeholder={t('fields.phone_placeholder')}
                    defaultValue={defaultValue}
                    required
                />
                <InputGroupAddon align="inline-end">
                    <InputGroupSeparator />
                    <InputGroupText
                        dir="ltr"
                        className="gap-2 font-medium text-foreground-secondary"
                    >
                        {t('fields.country_code')}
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
