import { useTranslation } from 'react-i18next';

import { Skeleton } from '@/components/ui/skeleton';

/**
 * «التسليم · جاري التحميل» (MW-4.0 4234:79389): until the deferred counts arrive, the content is three Background/
 * Muted blocks (radius 16, gap 16) where the KPI strip (152) and the board (320 × 2) will be; no fake numbers.
 */
export function DeliverySkeleton() {
    const { t } = useTranslation('delivery');

    return (
        <div
            role="status"
            aria-label={t('kpis.loading')}
            className="flex flex-col gap-4"
        >
            <Skeleton className="h-38 rounded-xl" />
            <Skeleton className="h-80 rounded-xl" />
            <Skeleton className="h-80 rounded-xl" />
        </div>
    );
}
