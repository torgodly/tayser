import {
    ArrowDown02Icon,
    ArrowUp02Icon,
    ArrowUpDownIcon,
} from '@hugeicons/core-free-icons';
import type { ReactNode } from 'react';

import { Icon } from '@/components/ui/icon';
import { TableHead } from '@/components/ui/table';

type DataTableSortHeaderProps = {
    sortable: boolean;
    sorted: false | 'asc' | 'desc';
    onSort: ((event: unknown) => void) | undefined;
    className?: string;
    children: ReactNode;
};

const sortIcons = {
    asc: ArrowUp02Icon,
    desc: ArrowDown02Icon,
} as const;

const ariaSort = { asc: 'ascending', desc: 'descending' } as const;

/** Table Header Cell (Text / Sortable / Sorted): a header button (gap 8) with a 16 px arrow-up-down, or arrow-up-02 / arrow-down-02 once sorted. */
export function DataTableSortHeader({
    sortable,
    sorted,
    onSort,
    className,
    children,
}: DataTableSortHeaderProps) {
    if (!sortable || onSort === undefined) {
        return (
            <TableHead scope="col" className={className}>
                {children}
            </TableHead>
        );
    }

    return (
        <TableHead
            scope="col"
            className={className}
            aria-sort={sorted === false ? 'none' : ariaSort[sorted]}
        >
            <button
                type="button"
                onClick={onSort}
                className="-mx-1 inline-flex items-center gap-2 rounded-xs px-1 text-sm font-medium text-foreground-secondary outline-none hover:text-foreground focus-visible:shadow-focus"
            >
                {children}
                <Icon
                    icon={
                        sorted === false ? ArrowUpDownIcon : sortIcons[sorted]
                    }
                    size="sm"
                    className={
                        sorted === false
                            ? 'text-icon-tertiary'
                            : 'text-icon-brand'
                    }
                />
            </button>
        </TableHead>
    );
}
