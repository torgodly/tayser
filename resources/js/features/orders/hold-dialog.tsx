import { useTranslation } from 'react-i18next';

import { ResultDialog } from '@/components/result-dialog';
import { ResultPanel } from '@/components/result-panel';
import { SummaryList } from '@/components/summary-list';
import { secondsBetween, useNow } from '@/hooks/use-now';

import { HoldActions } from './hold-actions';
import { holdContent } from './order-holds';
import type { OrderDetails } from './types';

/**
 * A held order's window (MW-3.4 «المتاح تغيّر» 4148:60713, «المنتج نفد قبل القبول» 4148:60963, «تعذّر القبول ·
 * المصرف لا يستجيب» 4148:61469): what changed before acceptance, its rows and the way forward.
 */
export function HoldDialog({
    order,
    canRespond,
    onReject,
    onClose,
}: {
    order: OrderDetails;
    canRespond: boolean;
    onReject: () => void;
    onClose: () => void;
}) {
    const { t, i18n } = useTranslation('orders');
    const now = useNow();
    const seconds = order.deadline_paused
        ? 0
        : secondsBetween(now, order.respond_by);
    const content = holdContent(t, order, seconds, i18n.language, now);

    return (
        <ResultDialog
            title={content.title}
            open
            focusStep
            onOpenChange={(open) => !open && onClose()}
        >
            <ResultPanel
                icon={content.icon}
                tone="warning"
                title={content.heading}
                description={content.description}
            />
            <SummaryList entries={content.entries} />
            <HoldActions
                order={order}
                canRespond={canRespond}
                onReject={onReject}
                onClose={onClose}
            />
        </ResultDialog>
    );
}
