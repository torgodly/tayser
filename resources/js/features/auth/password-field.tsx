import { useTranslation } from 'react-i18next';

import { Field, FieldError, FieldLabel } from '@/components/ui/field';
import { Input } from '@/components/ui/input';

type PasswordFieldProps = {
    name: 'password' | 'password_confirmation';
    autoComplete: 'current-password' | 'new-password';
    error?: string;
};

/** A password input with its label and error. */
export function PasswordField({
    name,
    autoComplete,
    error,
}: PasswordFieldProps) {
    const { t } = useTranslation('auth');

    return (
        <Field data-invalid={error !== undefined}>
            <FieldLabel htmlFor={name}>{t(`fields.${name}`)}</FieldLabel>
            <Input
                id={name}
                name={name}
                type="password"
                autoComplete={autoComplete}
                required
                aria-invalid={error !== undefined}
            />
            {error !== undefined && <FieldError>{error}</FieldError>}
        </Field>
    );
}
