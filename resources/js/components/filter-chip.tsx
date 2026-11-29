import { Cancel01Icon } from '@hugeicons/core-free-icons';
import { useTranslation } from 'react-i18next';

import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuRadioGroup,
    DropdownMenuRadioItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Icon, type IconProps } from '@/components/ui/icon';

export type FilterOption = { value: string; label: string };

export type FilterDefinition = {
    key: string;
    label: string;
    icon: IconProps['icon'];
    options: FilterOption[];
    /** Shown while no value is chosen ("الكل"). */
    allLabel: string;
};

type FilterChipProps = {
    filter: FilterDefinition;
    value: string | undefined;
    onChange: (value: string | null) => void;
};

/**
 * Data Table/Filter Chip Type=Filter (2108:395): h32, px10, py6, gap6, Surface, 1 px Border/Default, radius 8; a 16 px
 * icon, the filter name (Body/SM/Regular Text/Secondary) and value (Body/SM/Bold), and a 14 px cancel-01 that clears it.
 * The chip opens a radio menu of the options.
 */
export function FilterChip({ filter, value, onChange }: FilterChipProps) {
    const { t } = useTranslation('ui');
    const selected = filter.options.find((option) => option.value === value);

    return (
        <span className="inline-flex h-8 items-center gap-1.5 rounded-md border border-border bg-surface ps-2.5 pe-2.5 text-xs">
            <DropdownMenu>
                <DropdownMenuTrigger className="inline-flex items-center gap-1.5 rounded-xs outline-none focus-visible:shadow-focus">
                    <Icon
                        icon={filter.icon}
                        size="sm"
                        className="text-icon-secondary"
                    />
                    <span className="text-foreground-secondary">
                        {filter.label}
                    </span>
                    <span className="font-bold text-foreground">
                        {selected?.label ?? filter.allLabel}
                    </span>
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
            {selected !== undefined && (
                <button
                    type="button"
                    onClick={() => onChange(null)}
                    aria-label={t('filters.clear', { name: filter.label })}
                    className="relative flex rounded-xs text-icon-secondary outline-none after:absolute after:-inset-1.5 hover:text-icon focus-visible:shadow-focus"
                >
                    <Icon icon={Cancel01Icon} size={14} />
                </button>
            )}
        </span>
    );
}
