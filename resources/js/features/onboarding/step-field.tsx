import type { ComponentProps } from 'react';

import {
    Field,
    FieldDescription,
    FieldError,
    FieldLabel,
} from '@/components/ui/field';
import { Input } from '@/components/ui/input';

type StepFieldProps = Omit<ComponentProps<typeof Input>, 'size'> & {
    name: string;
    label: string;
    error?: string;
    hint?: string;
    required?: boolean;
};

/** An application field (Input lg: label Body/MD/Medium, 44 high, Body/LG value), its hint and its error. */
export function StepField({
    name,
    label,
    error,
    hint,
    required = false,
    ...input
}: StepFieldProps) {
    return (
        <Field invalid={error !== undefined} required={required}>
            <FieldLabel htmlFor={name}>{label}</FieldLabel>
            <Input id={name} name={name} size="lg" {...input} />
            {hint !== undefined && <FieldDescription>{hint}</FieldDescription>}
            {error !== undefined && <FieldError>{error}</FieldError>}
        </Field>
    );
}
