import { Search01Icon, Share08Icon } from '@hugeicons/core-free-icons';
import { useEffect, useId, useState, type ReactNode } from 'react';
import type { DateRange } from 'react-day-picker';
import { useTranslation } from 'react-i18next';

import { DateRangePicker } from '@/components/date-range-picker';
import { FilterChip, type FilterDefinition } from '@/components/filter-chip';
import { Button } from '@/components/ui/button';
import { Icon } from '@/components/ui/icon';
import { useUrlQuery, type UrlQuery } from '@/hooks/use-url-query';

const SEARCH_DELAY_MS = 300;

type FilterBarProps = {
    url: string;
    query: UrlQuery;
    only?: string[];
    searchPlaceholder: string;
    filters?: FilterDefinition[];
    /** Date range filter kept as `from` / `to` (YYYY-MM-DD) in the URL. */
    dateRange?: { placeholder: string };
    onExport?: () => void;
    /** Result line at the inline end ("3 جديدة", "عرض 1–10 من 118"). */
    summary?: ReactNode;
};

const isoDay = (date: Date) => date.toLocaleDateString('en-CA');

/**
 * Data Table/Toolbar (2110:646): a search row (px24, py20, Body/LG placeholder, 20 px search-01, Border/Subtle below)
 * and a filter row (px24, py12, gap8) of filter chips, an optional date range and export, and a result summary.
 * Every change goes to the URL (`router.get` with preserved state); search waits 300 ms after typing stops.
 */
export function FilterBar({
    url,
    query,
    only,
    searchPlaceholder,
    filters = [],
    dateRange,
    onExport,
    summary,
}: FilterBarProps) {
    const { t } = useTranslation('ui');
    const searchId = useId();
    const apply = useUrlQuery({ url, query, only });
    const [search, setSearch] = useState(query.search ?? '');

    useEffect(() => {
        if (search === (query.search ?? '')) {
            return;
        }

        const timer = window.setTimeout(
            () => apply({ search }),
            SEARCH_DELAY_MS,
        );

        return () => window.clearTimeout(timer);
    }, [search, query.search, apply]);

    const range: DateRange | undefined =
        query.from === undefined
            ? undefined
            : {
                  from: new Date(query.from),
                  to: query.to === undefined ? undefined : new Date(query.to),
              };

    return (
        <div data-slot="filter-bar" className="flex flex-col bg-surface">
            <div className="flex items-center gap-3 border-b border-border-subtle px-6 py-5">
                <Icon
                    icon={Search01Icon}
                    size="md"
                    className="text-icon-secondary"
                />
                <label htmlFor={searchId} className="sr-only">
                    {searchPlaceholder}
                </label>
                <input
                    id={searchId}
                    type="search"
                    value={search}
                    onChange={(event) => setSearch(event.currentTarget.value)}
                    placeholder={searchPlaceholder}
                    className="min-w-0 flex-1 bg-transparent text-base text-foreground outline-none placeholder:text-placeholder [&::-webkit-search-cancel-button]:hidden"
                />
            </div>
            <div className="flex flex-wrap items-center gap-2 px-6 py-3">
                {filters.map((filter) => (
                    <FilterChip
                        key={filter.key}
                        filter={filter}
                        value={query[filter.key]}
                        onChange={(value) => apply({ [filter.key]: value })}
                    />
                ))}
                {dateRange !== undefined && (
                    <DateRangePicker
                        className="h-8 w-auto"
                        placeholder={dateRange.placeholder}
                        value={range}
                        onChange={(next) =>
                            apply({
                                from:
                                    next?.from === undefined
                                        ? null
                                        : isoDay(next.from),
                                to:
                                    next?.to === undefined
                                        ? null
                                        : isoDay(next.to),
                            })
                        }
                    />
                )}
                <span className="flex-1" />
                {summary !== undefined && (
                    <p className="text-xs text-muted-foreground">{summary}</p>
                )}
                {onExport !== undefined && (
                    <Button variant="outline" size="sm" onClick={onExport}>
                        <Icon icon={Share08Icon} />
                        {t('filters.export')}
                    </Button>
                )}
            </div>
        </div>
    );
}
