import { useId } from 'react';

import { Field, FieldError } from '@/components/ui/field';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';

export type SelectOption = { value: string; label: string };

type StackedSelectFieldProps = {
    name: string;
    label: string;
    options: SelectOption[];
    defaultValue?: string | null;
    placeholder?: string;
    error?: string;
};

/**
 * Mobile Select (350:159) as drawn on the application steps: the kit Select trigger at 60 high, radius 16, px16, with
 * the label inside (Body/SM/Medium, Text/Secondary) above the value (Body/LG/Medium) and the chevron at the end. The
 * choice is submitted under `name`.
 */
export function StackedSelectField({
    name,
    label,
    options,
    defaultValue = null,
    placeholder,
    error,
}: StackedSelectFieldProps) {
    const labelId = useId();

    return (
        <Field invalid={error !== undefined}>
            <Select name={name} items={options} defaultValue={defaultValue}>
                <SelectTrigger
                    aria-labelledby={labelId}
                    aria-invalid={error !== undefined || undefined}
                    className="h-15 w-full rounded-xl px-4 [&_svg:not([class*='size-'])]:size-5"
                >
                    <span className="flex min-w-0 flex-1 flex-col items-start font-medium">
                        <span
                            id={labelId}
                            className="text-xs text-foreground-secondary"
                        >
                            {label}
                        </span>
                        <SelectValue
                            placeholder={placeholder}
                            className="w-full text-base text-foreground"
                        />
                    </span>
                </SelectTrigger>
                <SelectContent>
                    {options.map((option) => (
                        <SelectItem key={option.value} value={option.value}>
                            {option.label}
                        </SelectItem>
                    ))}
                </SelectContent>
            </Select>
            {error !== undefined && (
                <FieldError icon={false}>{error}</FieldError>
            )}
        </Field>
    );
}
