import { useTranslation } from 'react-i18next';

import { Badge } from '@/components/ui/badge';
import { formatNumber } from '@/lib/format';

import type { OrdersPageProps } from './types';

/**
 * The tags above the KPI strip, at the inline start: «طلب واحد تنتهي مهلته خلال ساعتين» (MW-3.0 «مهلة تقترب»
 * 4147:64759, Warning) before the auto-rejection, and «القبول التلقائي مفعّل لفرع قرجي · تغييره من «إعدادات القبول»»
 * (4147:64281, Info) when the branch accepts orders by itself.
 */
export function OrdersNotices({
    branch,
    dueSoon,
}: {
    branch: OrdersPageProps['branch'];
    dueSoon: number;
}) {
    const { t, i18n } = useTranslation('orders');
    const auto = branch?.acceptance_mode === 'auto';

    if (dueSoon === 0 && !auto) {
        return null;
    }

    return (
        <div role="status" className="-mb-1 flex flex-wrap items-center gap-2">
            {dueSoon > 0 && (
                <Badge tone="warning" className="h-5.5 rounded-md px-2.5">
                    {t('notices.due_soon', {
                        count: dueSoon,
                        formatted: formatNumber(dueSoon, i18n.language),
                    })}
                </Badge>
            )}
            {auto && branch !== null && (
                <Badge tone="info" className="h-5.5 rounded-md px-2.5">
                    {t('notices.auto', { branch: branch.name })}
                </Badge>
            )}
        </div>
    );
}
