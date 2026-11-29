import { ArrowDown01Icon, Calendar03Icon } from '@hugeicons/core-free-icons';
import { useState } from 'react';
import type { DateRange } from 'react-day-picker';
import { useTranslation } from 'react-i18next';

import { Button } from '@/components/ui/button';
import { Calendar } from '@/components/ui/calendar';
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
};

function rangeLabel(range: DateRange | undefined, locale: string) {
    if (range?.from === undefined) {
        return null;
    }

    const end = range.to ?? range.from;
    const dayMonth = { day: 'numeric', month: 'long' } as const;
    const full = { ...dayMonth, year: 'numeric' } as const;

    return `${formatDate(range.from.toISOString(), locale, dayMonth)} – ${formatDate(end.toISOString(), locale, full)}`;
}

/** The Figma Date Range Field: a 36 px field (calendar-03, value, chevron) opening the Calendar with Clear / Apply. */
export function DateRangePicker({
    value,
    onChange,
    placeholder,
    disabled = false,
    className,
}: DateRangePickerProps) {
    const { t, i18n } = useTranslation('ui');
    const [open, setOpen] = useState(false);
    const [draft, setDraft] = useState<DateRange | undefined>(value);
    const label = rangeLabel(value, i18n.language);

    return (
        <Popover
            open={open}
            onOpenChange={(next) => {
                setOpen(next);
                setDraft(value);
            }}
        >
            <PopoverTrigger
                disabled={disabled}
                className={cn(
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
            </PopoverTrigger>
            <PopoverContent align="start" className="w-auto gap-2">
                <Calendar
                    mode="range"
                    selected={draft}
                    onSelect={setDraft}
                    defaultMonth={draft?.from}
                />
                <div className="flex items-center gap-2 pt-2">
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
                </div>
            </PopoverContent>
        </Popover>
    );
}
