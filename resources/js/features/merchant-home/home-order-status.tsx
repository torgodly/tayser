import { useTranslation } from 'react-i18next';

import { toneOf } from '@/components/status-tones';
import { Badge } from '@/components/ui/badge';

const badgeTones = {
    new: 'warning',
    ready: 'success',
    with_driver: 'info',
} as const;

const canonicalTones = {
    draft: 'neutral',
    in_progress: 'info',
    in_review: 'warning',
    completed: 'success',
    blocked: 'danger',
    neutral: 'neutral',
} as const;

/** An order's status tag in «طلبات اليوم» (MW-1.0 4103:40230): the home's own labels first («بانتظار ردّك»), then the shared ones. */
export function HomeOrderStatus({ status }: { status: string }) {
    const { t } = useTranslation(['home', 'statuses']);
    const tone =
        badgeTones[status as keyof typeof badgeTones] ??
        canonicalTones[toneOf('order_status', status)];

    return (
        <Badge tone={tone} className="h-5.5 rounded-md ps-3 pe-2.5">
            {t([
                `home:orders.statuses.${status}`,
                `statuses:order_status.${status}`,
            ])}
        </Badge>
    );
}
