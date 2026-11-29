import { ArrowDown01Icon, Calendar03Icon } from '@hugeicons/core-free-icons';
import { useRef, useState, type ReactNode } from 'react';
import type { DateRange } from 'react-day-picker';
import { useTranslation } from 'react-i18next';

import { Button } from '@/components/ui/button';
import { Calendar, CalendarFooter } from '@/components/ui/calendar';
import { Icon } from '@/components/ui/icon';
import { fieldSurface } from '@/components/ui/input';
import {
    Popover,
    PopoverContent,
    PopoverTrigger,
} from '@/components/ui/popover';
import { formatDate } from '@/lib/format';
import { cn } from '@/lib/utils';

type DateRangePickerProps = {
    value: DateRange | undefined;
    onChange: (range: DateRange | undefined) => void;
    placeholder: string;
    disabled?: boolean;
    className?: string;
    /** For `<FieldLabel htmlFor>` or `<label for>`; the trigger is a button, so a label can name it. */
    id?: string;
    'aria-labelledby'?: string;
    'aria-describedby'?: string;
    'aria-invalid'?: boolean;
};

/** Focus the selected start day, else today, else the first day, when the calendar opens. */
function initialDay(popup: HTMLElement | null): HTMLElement | true {
    const candidates = [
        '[aria-selected=true] button',
        '[data-today=true] button',
        '[data-day] button',
    ];

    for (const selector of candidates) {
        const day = popup?.querySelector<HTMLElement>(selector);

        if (day) {
            return day;
        }
    }

    return true;
}

function rangeLabel(range: DateRange | undefined, locale: string) {
    if (range?.from === undefined) {
        return null;
    }

    const end = range.to ?? range.from;
    const dayMonth = { day: 'numeric', month: 'long' } as const;
    const full = { ...dayMonth, year: 'numeric' } as const;

    return `${formatDate(range.from.toISOString(), locale, dayMonth)} – ${formatDate(end.toISOString(), locale, full)}`;
}

type DateRangePopoverProps = {
    value: DateRange | undefined;
    onChange: (range: DateRange | undefined) => void;
    /** The trigger's content; the trigger is a button styled with `triggerClassName`. */
    children: ReactNode;
    triggerClassName: string;
    disabled?: boolean;
    labelling?: Pick<
        DateRangePickerProps,
        'id' | 'aria-labelledby' | 'aria-describedby' | 'aria-invalid'
    >;
};

/** The Calendar popover of a date range (focused on the selected day, Apply / Clear) behind any trigger look. */
export function DateRangePopover({
    value,
    onChange,
    children,
    triggerClassName,
    disabled = false,
    labelling,
}: DateRangePopoverProps) {
    const { t } = useTranslation('ui');
    const popupRef = useRef<HTMLDivElement>(null);
    const [open, setOpen] = useState(false);
    const [draft, setDraft] = useState<DateRange | undefined>(value);

    return (
        <Popover
            open={open}
            onOpenChange={(next) => {
                setOpen(next);
                setDraft(value);
            }}
        >
            <PopoverTrigger
                {...labelling}
                disabled={disabled}
                className={triggerClassName}
            >
                {children}
            </PopoverTrigger>
            <PopoverContent
                ref={popupRef}
                align="start"
                className="w-auto gap-2"
                initialFocus={() => initialDay(popupRef.current)}
            >
                <Calendar
                    mode="range"
                    selected={draft}
                    onSelect={setDraft}
                    defaultMonth={draft?.from}
                />
                <CalendarFooter>
                    <Button
                        size="sm"
                        onClick={() => {
                            onChange(draft);
                            setOpen(false);
                        }}
                    >
                        {t('date_picker.apply')}
                    </Button>
                    <Button
                        size="sm"
                        variant="ghost"
                        onClick={() => setDraft(undefined)}
                    >
                        {t('date_picker.clear')}
                    </Button>
                </CalendarFooter>
            </PopoverContent>
        </Popover>
    );
}

/** The Figma Date Range Field: a 36 px labelable field (calendar-03, value, chevron) opening the Calendar, focused on the selected day, with Apply / Clear. */
export function DateRangePicker({
    value,
    onChange,
    placeholder,
    disabled = false,
    className,
    ...labelling
}: DateRangePickerProps) {
    const { i18n } = useTranslation('ui');
    const label = rangeLabel(value, i18n.language);

    return (
        <DateRangePopover
            value={value}
            onChange={onChange}
            disabled={disabled}
            labelling={labelling}
            triggerClassName={cn(
                fieldSurface,
                'flex h-9 items-center gap-2 px-2.5 text-start text-sm data-popup-open:border-ring data-popup-open:shadow-focus',
                className,
            )}
        >
            <Icon
                icon={Calendar03Icon}
                size="sm"
                className="text-icon-secondary"
            />
            <span
                className={cn(
                    'flex-1 truncate',
                    label === null && 'text-placeholder',
                )}
            >
                {label ?? placeholder}
            </span>
            <Icon
                icon={ArrowDown01Icon}
                size={14}
                className="text-icon-secondary"
            />
        </DateRangePopover>
    );
}
