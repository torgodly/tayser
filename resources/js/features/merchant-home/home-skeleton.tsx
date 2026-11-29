import { useTranslation } from 'react-i18next';

import { Skeleton } from '@/components/ui/skeleton';
import { cn } from '@/lib/utils';

/** One card's frame while its content loads (no fake numbers, MW-1.0 «جاري التحميل» 4132:44158). */
function CardSkeleton({
    className,
    lines = 3,
}: {
    className?: string;
    lines?: number;
}) {
    return (
        <div
            className={cn(
                'flex flex-col gap-3 rounded-xl border border-shell-card-border bg-shell-card p-5',
                className,
            )}
        >
            <Skeleton className="h-4 w-32" />
            <Skeleton className="h-3 w-20" />
            {Array.from({ length: lines }, (_, index) => (
                <Skeleton key={index} className="h-14 w-full rounded-lg" />
            ))}
        </div>
    );
}

/** The KPI strip's skeleton: card frames at the real height. */
export function HomeKpiSkeleton({ cards }: { cards: number }) {
    const { t } = useTranslation('home');

    return (
        <div
            role="status"
            aria-label={t('loading')}
            className={cn(
                'grid grid-cols-1 gap-4 sm:grid-cols-2',
                cards > 2 && 'xl:grid-cols-4',
            )}
        >
            {Array.from({ length: cards }, (_, index) => (
                <div
                    key={index}
                    className="flex h-38 flex-col gap-2.5 rounded-xl border border-shell-card-border bg-shell-card p-4.5"
                >
                    <Skeleton className="h-4 w-28" />
                    <Skeleton className="h-3 w-20" />
                    <Skeleton className="mt-2 h-7 w-32" />
                    <Skeleton className="h-3 w-16" />
                </div>
            ))}
        </div>
    );
}

/** A dashboard row's skeleton: the narrow card and the wide one. */
export function HomeRowSkeleton({ single = false }: { single?: boolean }) {
    return (
        <div className="flex flex-col gap-4.5 lg:flex-row" aria-hidden="true">
            {!single && <CardSkeleton className="lg:w-90 lg:shrink-0" />}
            <CardSkeleton className="flex-1" lines={4} />
        </div>
    );
}
