import { useTranslation } from 'react-i18next';

import {
    Pagination,
    PaginationContent,
    PaginationEllipsis,
    PaginationItem,
    PaginationLink,
    PaginationNext,
    PaginationPrevious,
    PaginationSummary,
} from '@/components/ui/pagination';
import { useUrlQuery, type UrlQuery } from '@/hooks/use-url-query';
import { formatNumber } from '@/lib/format';

/** Laravel's paginator meta, as list pages share it. */
export type PageMeta = {
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
};

type ServerPaginationProps = {
    meta: PageMeta;
    url: string;
    query: UrlQuery;
    only?: string[];
    /** Noun for the summary ("طلب"); defaults to the generic one, `''` for none («عرض 1–8 من 214»). */
    noun?: string;
    /** Where «عرض 1–8 من 214» sits: the inline end (default) or the inline start with the pager at the end (MW-2.0 4103:41474). */
    summaryAt?: 'start' | 'end';
};

/** Pages to show: first, last, current ±1, with gaps as null. */
function pageWindow(current: number, last: number): (number | null)[] {
    const pages = [...new Set([1, current - 1, current, current + 1, last])]
        .filter((page) => page >= 1 && page <= last)
        .sort((a, b) => a - b);

    return pages.flatMap((page, index) =>
        index > 0 && page - (pages[index - 1] ?? page) > 1
            ? [null, page]
            : [page],
    );
}

/**
 * Pagination (320:439) for a server-paginated list: h60, px16, py12; "عرض 1–10 من 118" at the inline end; each page
 * is a `router.get` with the current filters (preserveState, preserveScroll, replace, partial `only`).
 */
export function ServerPagination({
    meta,
    url,
    query,
    only,
    noun,
    summaryAt = 'end',
}: ServerPaginationProps) {
    const { t, i18n } = useTranslation('ui');
    const apply = useUrlQuery({ url, query, only });
    const go = (page: number) =>
        apply({ page: page === 1 ? null : String(page) });
    const from =
        meta.total === 0 ? 0 : (meta.current_page - 1) * meta.per_page + 1;
    const to = Math.min(meta.current_page * meta.per_page, meta.total);
    const number = (value: number) => formatNumber(value, i18n.language);
    const first = meta.current_page <= 1;
    const last = meta.current_page >= meta.last_page;

    const summary = (
        <PaginationSummary>
            {t('table.summary', {
                from: number(from),
                to: number(to),
                total: number(meta.total),
                noun: noun ?? t('table.rows'),
            }).trim()}
        </PaginationSummary>
    );

    return (
        <div className="flex min-h-15 flex-wrap items-center justify-between gap-3 px-4 py-3">
            {summaryAt === 'start' && summary}
            <Pagination>
                <PaginationPrevious
                    render={<button type="button" />}
                    aria-disabled={first || undefined}
                    onClick={() => !first && go(meta.current_page - 1)}
                />
                <PaginationContent>
                    {pageWindow(meta.current_page, meta.last_page).map(
                        (page, index) => (
                            <PaginationItem key={page ?? `gap-${index}`}>
                                {page === null ? (
                                    <PaginationEllipsis />
                                ) : (
                                    <PaginationLink
                                        render={<button type="button" />}
                                        isActive={page === meta.current_page}
                                        page={number(page)}
                                        onClick={() => go(page)}
                                    >
                                        {number(page)}
                                    </PaginationLink>
                                )}
                            </PaginationItem>
                        ),
                    )}
                </PaginationContent>
                <PaginationNext
                    render={<button type="button" />}
                    aria-disabled={last || undefined}
                    onClick={() => !last && go(meta.current_page + 1)}
                />
            </Pagination>
            {summaryAt === 'end' && summary}
        </div>
    );
}
