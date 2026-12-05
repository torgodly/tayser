import { useTranslation } from 'react-i18next';

import { Badge } from '@/components/ui/badge';
import { formatDate, formatRelativeDateTime } from '@/lib/format';

import { currentAttempt, stageOf, type DeliveryStage } from './delivery-stage';
import { driverFirstName } from './delivery-text';
import type { DeliveryDetails } from './types';

const tones = {
    awaiting_driver: 'warning',
    assigned: 'info',
    with_driver: 'info',
    awaiting_cash: 'warning',
    failed: 'danger',
    in_branch: 'success',
    done: 'success',
} as const satisfies Record<DeliveryStage, string>;

/**
 * The panel's heading (4159:61827, gap 6): the state tag (h22, radius 8: «بانتظار تعيين سائق», «مع السائق», «سلّم ·
 * بانتظار الكاش»), the Heading/LG title («جاهز وينتظر سائقاً», «الطلب في الطريق مع فرج», «استلم الكاش من فرج») and
 * what happens now.
 */
export function DeliveryPanelHeading({ order }: { order: DeliveryDetails }) {
    const { t, i18n } = useTranslation('delivery');
    const stage = stageOf(order);
    const attempt = currentAttempt(order);
    const driver = driverFirstName(attempt?.driver ?? order.cash?.driver);
    const values = {
        driver,
        attempt: t(`panel.attempt_ordinal.${attempt?.attempt_no ?? 1}`),
        choice_by:
            attempt?.customer_choice_by == null
                ? ''
                : formatRelativeDateTime(
                      attempt.customer_choice_by,
                      i18n.language,
                  ),
        pickup_by:
            attempt?.pickup_by == null
                ? ''
                : formatDate(attempt.pickup_by, i18n.language, {
                      day: 'numeric',
                      month: 'long',
                  }),
        status: order.status,
    };
    const returned = stage === 'in_branch' && attempt?.status === 'returned';
    const key = returned ? 'returned' : stage;

    return (
        <div className="flex flex-col items-start gap-1.5">
            <Badge tone={tones[stage]} className="h-5.5 rounded-md ps-3 pe-2.5">
                {t(`panel.tag.${key}`)}
            </Badge>
            <p
                data-step-focus=""
                tabIndex={-1}
                className="text-2xl font-bold text-foreground outline-none"
            >
                {t(`panel.title.${key}`, values)}
            </p>
            <p className="text-sm text-foreground-secondary">
                {t(`panel.sub.${key}`, values)}
            </p>
        </div>
    );
}
