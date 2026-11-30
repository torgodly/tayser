import {
    Field,
    FieldDescription,
    FieldError,
    FieldLabel,
} from '@/components/ui/field';

import { MoneyInput } from './money-input';

/** A labelled dinar amount (MW-2.1 «أسعار إضافية» 4119:26168): Body/MD label, the field, a Body/SM hint and the error. */
export function MoneyField({
    id,
    label,
    hint,
    value,
    error,
    placeholder,
    required = false,
    icon = false,
    stepFocus = false,
    onChange,
}: {
    id: string;
    label: string;
    hint?: string;
    value: string;
    error?: string;
    placeholder?: string;
    required?: boolean;
    icon?: boolean;
    stepFocus?: boolean;
    onChange: (value: string) => void;
}) {
    return (
        <Field invalid={error !== undefined} required={required}>
            <FieldLabel htmlFor={id}>{label}</FieldLabel>
            <MoneyInput
                id={id}
                icon={icon}
                stepFocus={stepFocus}
                value={value}
                placeholder={placeholder}
                invalid={error !== undefined}
                describedBy={hint === undefined ? undefined : `${id}-hint`}
                onChange={onChange}
            />
            {hint !== undefined && (
                <FieldDescription id={`${id}-hint`}>{hint}</FieldDescription>
            )}
            {error !== undefined && <FieldError>{error}</FieldError>}
        </Field>
    );
}
