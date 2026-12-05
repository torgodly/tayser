import { Search01Icon, Share08Icon } from '@hugeicons/core-free-icons';
import { useEffect, useId, useState, type ReactNode } from 'react';
import type { DateRange } from 'react-day-picker';
import { useTranslation } from 'react-i18next';

import { AddFilterChip } from '@/components/add-filter-chip';
import { FilterChip, type FilterDefinition } from '@/components/filter-chip';
import { PeriodFilterChip } from '@/components/period-filter-chip';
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
    /** Filters behind the trailing «+» chip; one shows as a chip once added or while it has a value in the URL. */
    moreFilters?: FilterDefinition[];
    /** The period chip («الفترة»), kept as `from` / `to` (YYYY-MM-DD) in the URL. */
    period?: { label: string; allLabel: string };
    onExport?: () => void;
    /** Result line at the inline end ("3 جديدة", "عرض 1–10 من 118"), or a Skeleton while the list reloads. */
    summary?: ReactNode;
};

const isoDay = (date: Date) => date.toLocaleDateString('en-CA');

function rangeFrom(query: UrlQuery): DateRange | undefined {
    return query.from === undefined
        ? undefined
        : {
              from: new Date(query.from),
              to: query.to === undefined ? undefined : new Date(query.to),
          };
}

/**
 * The list screens' table toolbar (B-1.1 4277:124522; canonical over Data Table/Toolbar 2110:646, owner decision): a
 * search row (px20, py14, gap12, Body/LG placeholder, 20 px search-01, Border/Subtle below) and a filter row (px20,
 * py10, gap8, Border/Subtle below) with, in reading order, the filter chips, the period chip, the «+» add-filter chip
 * (last, as drawn in MW-3.0 4147:60952 and MW-4.0 4158:67531–34), then export and a summary.
 * Every change goes to the URL (`router.get` with preserved state); search waits 300 ms after typing stops.
 */
export function FilterBar({
    url,
    query,
    only,
    searchPlaceholder,
    filters = [],
    moreFilters = [],
    period,
    onExport,
    summary,
}: FilterBarProps) {
    const { t } = useTranslation('ui');
    const searchId = useId();
    const apply = useUrlQuery({ url, query, only });
    const [search, setSearch] = useState(query.search ?? '');
    const [added, setAdded] = useState<string[]>([]);
    const [removed, setRemoved] = useState<string[]>([]);
    const kept = filters.filter((filter) => !removed.includes(filter.key));
    const shown = moreFilters.filter(
        (filter) =>
            added.includes(filter.key) ||
            (query[filter.key] !== undefined &&
                !(filter.idleValues ?? []).includes(query[filter.key] ?? '')),
    );
    const addable = [
        ...filters.filter((filter) => removed.includes(filter.key)),
        ...moreFilters.filter((filter) => !shown.includes(filter)),
    ];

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

    return (
        <div data-slot="filter-bar" className="flex flex-col bg-surface">
            <div className="flex items-center gap-3 border-b border-border-subtle px-5 py-3.5 focus-within:ring-2 focus-within:ring-border-brand focus-within:ring-inset">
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
            <div className="flex flex-wrap items-center gap-2 border-b border-border-subtle px-5 py-2.5">
                {[...kept, ...shown].map((filter) => (
                    <FilterChip
                        key={filter.key}
                        filter={filter}
                        value={query[filter.key]}
                        onChange={(value) => apply({ [filter.key]: value })}
                        onRemove={() => {
                            setRemoved([...removed, filter.key]);
                            setAdded(added.filter((key) => key !== filter.key));
                        }}
                    />
                ))}
                {period !== undefined && (
                    <PeriodFilterChip
                        label={period.label}
                        allLabel={period.allLabel}
                        value={rangeFrom(query)}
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
                {addable.length > 0 && (
                    <AddFilterChip
                        filters={addable}
                        onAdd={(key) => {
                            setAdded([...added, key]);
                            setRemoved(removed.filter((gone) => gone !== key));
                        }}
                    />
                )}
                <span className="flex-1" />
                {summary !== undefined && (
                    <div className="text-xs text-muted-foreground">
                        {summary}
                    </div>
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
