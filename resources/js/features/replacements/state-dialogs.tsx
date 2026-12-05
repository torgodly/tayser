import {
    CalendarRemove01Icon,
    TimeQuarterPassIcon,
} from '@hugeicons/core-free-icons';
import { useTranslation } from 'react-i18next';

import { Button } from '@/components/ui/button';

import { ReplacementNotice } from './replacement-notice';
import type { ReplacementDetails } from './types';

const reference = (
    t: (key: string) => string,
    request: ReplacementDetails,
) => ({
    id: 'order',
    label: t('common.order'),
    value: <bdi>{request.reference}</bdi>,
});

/**
 * «خارج المدة» (MW-5.4): the customer asked after the 7 days. «قبول للفحص ودياً» goes on to how the product reaches
 * the branch; «توجيه لضمان الوكيل» to its confirmation.
 */
export function OutOfWindowDialog({
    request,
    onGoodwill,
    onWarranty,
    onClose,
}: {
    request: ReplacementDetails;
    onGoodwill: () => void;
    onWarranty: () => void;
    onClose: () => void;
}) {
    const { t } = useTranslation('replacements');

    return (
        <ReplacementNotice
            title={t('out_of_window.title')}
            icon={CalendarRemove01Icon}
            tone="warning"
            heading={t('out_of_window.heading')}
            description={t('out_of_window.description', {
                count: request.window_day,
            })}
            entries={[
                reference(t, request),
                {
                    id: 'product',
                    label: t('common.product'),
                    value: request.product.name,
                },
                {
                    id: 'since_delivery',
                    label: t('panel.rows.since_delivery'),
                    value: t('out_of_window.days', {
                        count: request.window_day,
                    }),
                    emphasis: true,
                },
            ]}
            onClose={onClose}
            actions={
                <>
                    <Button size="xl" onClick={onGoodwill}>
                        {t('out_of_window.goodwill')}
                    </Button>
                    <Button size="xl" variant="ghost" onClick={onWarranty}>
                        {t('out_of_window.warranty')}
                    </Button>
                </>
            }
        />
    );
}

/**
 * «انتهت المهلة» (MW-5.4): nobody answered within 2 business days, so Tayser's support follows the request with the
 * customer; the store reads it until support rules.
 */
export function EscalatedDialog({
    request,
    onClose,
}: {
    request: ReplacementDetails;
    onClose: () => void;
}) {
    const { t } = useTranslation('replacements');

    return (
        <ReplacementNotice
            title={t('escalated.title')}
            icon={TimeQuarterPassIcon}
            tone="danger"
            heading={t('escalated.heading')}
            description={t('escalated.description')}
            entries={[
                reference(t, request),
                {
                    id: 'product',
                    label: t('common.product'),
                    value: request.product.name,
                },
                {
                    id: 'status',
                    label: t('common.status'),
                    value: t('escalated.with_support'),
                    emphasis: true,
                },
            ]}
            onClose={onClose}
            actions={
                <Button size="xl" onClick={onClose}>
                    {t('common.back_to_list')}
                </Button>
            }
        />
    );
}
