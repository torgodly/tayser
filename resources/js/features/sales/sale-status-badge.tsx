import { useTranslation } from 'react-i18next';

import { Badge, BadgeDot } from '@/components/ui/badge';

import type { SaleStatus } from './types';

const tones = {
    cart: 'neutral',
    awaiting_customer: 'warning',
    confirmed: 'success',
    expired: 'danger',
    rejected_by_customer: 'danger',
    cancelled: 'neutral',
} as const;

/** A sale's status as a dotted badge (MW-1.2 table «الحالة»), labelled from the server's enum words. */
export function SaleStatusBadge({ status }: { status: SaleStatus }) {
    const { t } = useTranslation('statuses');

    return (
        <Badge tone={tones[status]}>
            <BadgeDot />
            {t(`sale_session_status.${status}`)}
        </Badge>
    );
}
