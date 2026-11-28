import { useTranslation } from 'react-i18next';

import {
    Field,
    FieldDescription,
    FieldError,
    FieldLabel,
} from '@/components/ui/field';
import { Input } from '@/components/ui/input';

type PhoneFieldProps = {
    error?: string;
    defaultValue?: string;
};

/** The registered phone number, typed in any Libyan notation; always left-to-right. */
export function PhoneField({ error, defaultValue }: PhoneFieldProps) {
    const { t } = useTranslation('auth');

    return (
        <Field data-invalid={error !== undefined}>
            <FieldLabel htmlFor="phone">{t('fields.phone')}</FieldLabel>
            <Input
                id="phone"
                name="phone"
                type="tel"
                dir="ltr"
                inputMode="tel"
                autoComplete="username"
                required
                defaultValue={defaultValue}
                aria-invalid={error !== undefined}
                aria-describedby="phone-hint"
            />
            <FieldDescription id="phone-hint">
                {t('fields.phone_hint')}
            </FieldDescription>
            {error !== undefined && <FieldError>{error}</FieldError>}
        </Field>
    );
}
