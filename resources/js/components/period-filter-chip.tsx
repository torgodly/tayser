import { Calendar03Icon } from '@hugeicons/core-free-icons';
import type { DateRange } from 'react-day-picker';
import { useTranslation } from 'react-i18next';

import { DateRangePopover } from '@/components/date-range-picker';
import {
    FilterChipFrame,
    FilterChipLabel,
    filterChipTrigger,
} from '@/components/filter-chip';
import { formatDate } from '@/lib/format';

type PeriodFilterChipProps = {
    /** The chip's name («الفترة»). */
    label: string;
    /** Shown while no period is chosen («الكل»). */
    allLabel: string;
    value: DateRange | undefined;
    onChange: (range: DateRange | undefined) => void;
};

const isWholeMonth = (from: Date, to: Date) =>
    from.getDate() === 1 &&
    from.getMonth() === to.getMonth() &&
    from.getFullYear() === to.getFullYear() &&
    new Date(to.getFullYear(), to.getMonth() + 1, 0).getDate() === to.getDate();

/** «نوفمبر» for a whole month, else «1 نوف – 15 نوف»; one day reads as that day. */
function compactRange(range: DateRange, locale: string): string {
    const from = range.from ?? new Date();
    const to = range.to ?? from;

    if (isWholeMonth(from, to)) {
        return formatDate(from.toISOString(), locale, { month: 'long' });
    }

    const day = { day: 'numeric', month: 'short' } as const;
    const start = formatDate(from.toISOString(), locale, day);
    const end = formatDate(to.toISOString(), locale, day);

    return start === end ? start : `${start} – ${end}`;
}

/**
 * The list screens' period filter (B-1.1 4277:124577) as a Filter Chip: calendar-03 16, «الفترة» Regular and the
 * period Bold, cancel-01 14 to clear, opening the range Calendar.
 */
export function PeriodFilterChip({
    label,
    allLabel,
    value,
    onChange,
}: PeriodFilterChipProps) {
    const { t, i18n } = useTranslation('ui');
    const chosen = value?.from !== undefined;

    return (
        <FilterChipFrame
            clearLabel={t('filters.clear', { name: label })}
            onClear={chosen ? () => onChange(undefined) : undefined}
        >
            <DateRangePopover
                value={value}
                onChange={onChange}
                triggerClassName={filterChipTrigger}
            >
                <FilterChipLabel
                    icon={Calendar03Icon}
                    label={label}
                    value={
                        value === undefined || !chosen
                            ? allLabel
                            : compactRange(value, i18n.language)
                    }
                />
            </DateRangePopover>
        </FilterChipFrame>
    );
}
