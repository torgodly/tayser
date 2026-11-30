import { Cancel01Icon } from '@hugeicons/core-free-icons';
import type { ReactNode } from 'react';
import { useTranslation } from 'react-i18next';

import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuRadioGroup,
    DropdownMenuRadioItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Icon, type IconProps } from '@/components/ui/icon';
import { cn } from '@/lib/utils';

export type FilterOption = { value: string; label: string };

export type FilterDefinition = {
    key: string;
    label: string;
    icon: IconProps['icon'];
    options: FilterOption[];
    /** Shown while no value is chosen ("الكل"). */
    allLabel: string;
    /** Behind «+», values that do not bring the chip out (MW-3.0: the tab a KPI card already shows). */
    idleValues?: string[];
    /** A fixed scope shown as a chip without a menu or clear (a branch-bound staff member's own branch). */
    readOnly?: boolean;
    /** The ✕ shows even without a value (MW-3.0 4147:60952): it then takes the chip off the bar, back behind «+». */
    removable?: boolean;
};

/** The chip's trigger fills the whole 32 px chip (2.5.8): the chip is one control, as drawn. */
export const filterChipTrigger =
    'inline-flex h-full min-w-0 items-center gap-1.5 rounded-md ps-2.5 outline-none focus-visible:shadow-focus data-popup-open:bg-hover';

type FilterChipFrameProps = {
    /** The trigger element (menu or popover), styled with `filterChipTrigger`. */
    children: ReactNode;
    /** Shown while a value is chosen: the 14 px cancel-01 that clears it. */
    clearLabel?: string;
    onClear?: () => void;
};

/**
 * Data Table/Filter Chip Type=Filter (2108:395): h32, Surface, 1 px Border/Default, radius 8, Body/SM. The trigger
 * covers the chip (px10, gap6); when a value is set the cancel-01 clear button takes the inline end (its own 24 px
 * target), so a click anywhere on the chip either opens it or clears it.
 */
export function FilterChipFrame({
    children,
    clearLabel,
    onClear,
}: FilterChipFrameProps) {
    const clearable = onClear !== undefined && clearLabel !== undefined;

    return (
        <span
            className={cn(
                'inline-flex h-8 items-stretch rounded-md border border-border bg-surface text-xs',
                !clearable && '*:pe-2.5',
            )}
        >
            {children}
            {clearable && (
                <button
                    type="button"
                    onClick={onClear}
                    aria-label={clearLabel}
                    className="flex items-center rounded-md ps-1.5 pe-2.5 text-icon-secondary outline-none hover:text-icon focus-visible:shadow-focus"
                >
                    <Icon icon={Cancel01Icon} size={14} />
                </button>
            )}
        </span>
    );
}

/** The chip's content: a 16 px icon, the filter name (Body/SM/Regular Text/Secondary) and its value (Body/SM/Bold). */
export function FilterChipLabel({
    icon,
    label,
    value,
}: {
    icon: IconProps['icon'];
    label: string;
    value: string;
}) {
    return (
        <>
            <Icon icon={icon} size="sm" className="text-icon-secondary" />
            <span className="text-foreground-secondary">{label}</span>
            <span className="truncate font-bold text-foreground">{value}</span>
        </>
    );
}

type FilterChipProps = {
    filter: FilterDefinition;
    value: string | undefined;
    onChange: (value: string | null) => void;
    /** Takes a `removable` chip without a value off the bar. */
    onRemove?: () => void;
};

/** A Filter Chip that opens a radio menu of the filter's options ("الكل" first). */
export function FilterChip({
    filter,
    value,
    onChange,
    onRemove,
}: FilterChipProps) {
    const { t } = useTranslation('ui');
    const selected = filter.options.find((option) => option.value === value);

    if (filter.readOnly === true) {
        return (
            <FilterChipFrame>
                <span className="inline-flex h-full min-w-0 items-center gap-1.5 ps-2.5">
                    <FilterChipLabel
                        icon={filter.icon}
                        label={filter.label}
                        value={selected?.label ?? filter.allLabel}
                    />
                </span>
            </FilterChipFrame>
        );
    }

    return (
        <FilterChipFrame
            clearLabel={t('filters.clear', { name: filter.label })}
            onClear={
                selected !== undefined
                    ? () => onChange(null)
                    : filter.removable === true
                      ? onRemove
                      : undefined
            }
        >
            <DropdownMenu>
                <DropdownMenuTrigger className={filterChipTrigger}>
                    <FilterChipLabel
                        icon={filter.icon}
                        label={filter.label}
                        value={selected?.label ?? filter.allLabel}
                    />
                </DropdownMenuTrigger>
                <DropdownMenuContent className="min-w-48">
                    <DropdownMenuRadioGroup
                        value={value ?? ''}
                        onValueChange={(next: string) =>
                            onChange(next === '' ? null : next)
                        }
                    >
                        <DropdownMenuRadioItem value="">
                            {filter.allLabel}
                        </DropdownMenuRadioItem>
                        {filter.options.map((option) => (
                            <DropdownMenuRadioItem
                                key={option.value}
                                value={option.value}
                            >
                                {option.label}
                            </DropdownMenuRadioItem>
                        ))}
                    </DropdownMenuRadioGroup>
                </DropdownMenuContent>
            </DropdownMenu>
        </FilterChipFrame>
    );
}
