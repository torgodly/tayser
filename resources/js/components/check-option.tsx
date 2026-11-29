import { useId } from 'react';

import { Checkbox } from '@/components/ui/checkbox';
import {
    Field,
    FieldContent,
    FieldDescription,
    FieldLabel,
} from '@/components/ui/field';

type CheckOptionProps = {
    name: string;
    value?: string;
    label: string;
    description?: string;
    defaultChecked?: boolean;
    checked?: boolean;
    onCheckedChange?: (checked: boolean) => void;
};

/**
 * Checkbox (308:61) with its text: the 20 px box at the start (gap 10), the label (Body/MD/Medium) and an optional
 * description (Body/SM/Regular, Text/Tertiary).
 */
export function CheckOption({
    name,
    value,
    label,
    description,
    defaultChecked,
    checked,
    onCheckedChange,
}: CheckOptionProps) {
    const id = useId();

    return (
        <Field orientation="horizontal" className="items-start gap-2.5">
            <Checkbox
                id={id}
                name={name}
                value={value}
                defaultChecked={defaultChecked}
                checked={checked}
                onCheckedChange={onCheckedChange}
            />
            <FieldContent>
                <FieldLabel htmlFor={id} className="font-medium">
                    {label}
                </FieldLabel>
                {description !== undefined && (
                    <FieldDescription>{description}</FieldDescription>
                )}
            </FieldContent>
        </Field>
    );
}
