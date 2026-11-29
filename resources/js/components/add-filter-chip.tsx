import { PlusSignIcon } from '@hugeicons/core-free-icons';
import { useTranslation } from 'react-i18next';

import type { FilterDefinition } from '@/components/filter-chip';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Icon } from '@/components/ui/icon';

type AddFilterChipProps = {
    /** Filters not on the bar yet. */
    filters: FilterDefinition[];
    onAdd: (key: string) => void;
};

/** The leading «+» Filter Chip (B-1.1 4277:124577): 32 × 32, Surface, Border/Default, radius 8; lists the filters to add. */
export function AddFilterChip({ filters, onAdd }: AddFilterChipProps) {
    const { t } = useTranslation('ui');

    return (
        <DropdownMenu>
            <DropdownMenuTrigger
                aria-label={t('filters.add')}
                className="flex size-8 items-center justify-center rounded-md border border-border bg-surface text-icon-secondary outline-none hover:text-icon focus-visible:shadow-focus data-popup-open:bg-hover"
            >
                <Icon icon={PlusSignIcon} size="sm" />
            </DropdownMenuTrigger>
            <DropdownMenuContent align="start" className="min-w-48">
                {filters.map((filter) => (
                    <DropdownMenuItem
                        key={filter.key}
                        onClick={() => onAdd(filter.key)}
                    >
                        <Icon icon={filter.icon} size="sm" />
                        {filter.label}
                    </DropdownMenuItem>
                ))}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
