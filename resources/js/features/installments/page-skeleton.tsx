import { useTranslation } from 'react-i18next';

import { Skeleton } from '@/components/ui/skeleton';

/**
 * While the month loads (MW-6.0 4234:91799): three Skeleton blocks in the KPIs' and table's place, 150 then two 320
 * high, radius 16, gap 16. Announced as busy.
 */
export function PageSkeleton() {
    const { t } = useTranslation('ui');

    return (
        <div
            role="status"
            aria-busy="true"
            aria-label={t('loading')}
            className="flex flex-col gap-4"
        >
            <Skeleton className="h-37.5 rounded-2xl" />
            <Skeleton className="h-80 rounded-2xl" />
            <Skeleton className="h-80 rounded-2xl" />
        </div>
    );
}
