import { ArrowDown01Icon } from '@hugeicons/core-free-icons';
import { useId, useState } from 'react';
import { useTranslation } from 'react-i18next';

import { Calendar } from '@/components/ui/calendar';
import { Field, FieldError, FieldLabel } from '@/components/ui/field';
import { Icon } from '@/components/ui/icon';
import { fieldSurface } from '@/components/ui/input';
import {
    Popover,
    PopoverContent,
    PopoverTrigger,
} from '@/components/ui/popover';
import { formatDate } from '@/lib/format';
import { cn } from '@/lib/utils';

type DateFieldProps = {
    name: string;
    label: string;
    /** `YYYY-MM-DD`, or empty. */
    defaultValue?: string;
    /**
     * `input`: Input lg as on step 1 (label above, 44 high, Body/LG/Regular value, 4106:18370). `stacked`: Mobile
     * Select as on step 3 (label inside above the value, Body/LG/Medium, arrow-down 20 at the end, 4106:18697).
     */
    variant?: 'input' | 'stacked';
    /** The years offered in the month/year lists (a birth date goes far back, an expiry forward). */
    fromYear: number;
    toYear: number;
    error?: string;
};

const toIso = (date: Date) =>
    `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;

const fromIso = (value: string) => {
    const [year, month, day] = value.split('-').map(Number);

    return year && month && day ? new Date(year, month - 1, day) : undefined;
};

/**
 * A date as the application draws it («14 مارس 1992»): a button styled as the field that opens the kit Calendar in a
 * Popover (Arabic months, RTL, arrow keys move by day, Enter picks), with month and year lists to jump far. The value
 * is submitted as `YYYY-MM-DD` under `name`.
 */
export function DateField({
    name,
    label,
    defaultValue = '',
    variant = 'input',
    fromYear,
    toYear,
    error,
}: DateFieldProps) {
    const { i18n } = useTranslation();
    const id = useId();
    const [open, setOpen] = useState(false);
    const [value, setValue] = useState(defaultValue);
    const selected = value === '' ? undefined : fromIso(value);
    const shown =
        selected === undefined
            ? ''
            : formatDate(`${value}T12:00:00`, i18n.language, {
                  day: 'numeric',
                  month: 'long',
                  year: 'numeric',
              });
    const stacked = variant === 'stacked';

    return (
        <Field invalid={error !== undefined} className="min-w-0">
            {!stacked && <FieldLabel htmlFor={id}>{label}</FieldLabel>}
            <Popover open={open} onOpenChange={setOpen}>
                <PopoverTrigger
                    id={id}
                    data-size={stacked ? undefined : 'lg'}
                    aria-label={stacked ? `${label} ${shown}` : undefined}
                    aria-invalid={error !== undefined || undefined}
                    className={cn(
                        fieldSurface,
                        'flex items-center gap-2 text-start data-popup-open:border-ring data-popup-open:shadow-focus',
                        stacked
                            ? 'h-15 rounded-xl px-4 font-medium shadow-none'
                            : 'h-11 px-3 text-base',
                    )}
                >
                    {stacked ? (
                        <span className="flex min-w-0 flex-1 flex-col">
                            <span className="text-xs text-foreground-secondary">
                                {label}
                            </span>
                            <span className="truncate text-base">{shown}</span>
                        </span>
                    ) : (
                        <span className="flex-1 truncate">{shown}</span>
                    )}
                    {stacked && (
                        <Icon
                            icon={ArrowDown01Icon}
                            size="md"
                            className="text-icon-secondary"
                        />
                    )}
                </PopoverTrigger>
                <PopoverContent align="start" className="w-auto">
                    <Calendar
                        mode="single"
                        captionLayout="dropdown"
                        startMonth={new Date(fromYear, 0)}
                        endMonth={new Date(toYear, 11)}
                        selected={selected}
                        defaultMonth={selected}
                        autoFocus
                        classNames={{
                            dropdowns: 'flex items-center gap-1',
                            dropdown_root:
                                'relative flex items-center rounded-md px-1 hover:bg-hover has-focus-visible:shadow-focus',
                            dropdown:
                                'absolute inset-0 cursor-pointer opacity-0',
                            caption_label:
                                'flex items-center gap-1 text-sm font-bold text-foreground',
                        }}
                        onSelect={(date) => {
                            setValue(date === undefined ? '' : toIso(date));
                            setOpen(false);
                        }}
                    />
                </PopoverContent>
            </Popover>
            <input type="hidden" name={name} value={value} />
            {error !== undefined && <FieldError>{error}</FieldError>}
        </Field>
    );
}
