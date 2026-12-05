import { Form } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

import { Button } from '@/components/ui/button';
import merchant from '@/routes/merchant';

import type { DeliveryStep } from './delivery-row-actions';
import type { DeliveryStage } from './delivery-stage';
import type { Attempt } from './types';

/**
 * The panel's action bar (4159:61856 + 4160:66261, py12 gap10): a centred Body/SM note over full-width 52 px buttons.
 * Waiting for a driver: «تعيين سائق»; assigned: «خرج مع السائق», «تغيير السائق» (and «إعادة إرسال الرسالة» when the
 * text failed); out with the driver (4159:61919): «تأكيد التسليم برمز الزبون» and «تعذّر التوصيل»; failed:
 * «إعادة الجدولة» and «إرجاع للفرع»; waiting for the cash (4159:64083): «استلام الكاش من السائق»; at the branch:
 * «سلّم برمز الاستلام».
 */
export function DeliveryPanelActions({
    stage,
    attempt,
    onStep,
}: {
    stage: DeliveryStage;
    attempt: Attempt | null;
    onStep: (step: DeliveryStep) => void;
}) {
    const { t } = useTranslation('delivery');
    const button = (
        step: DeliveryStep,
        variant: 'default' | 'outline' | 'ghost' = 'default',
        label: string = step,
    ) => (
        <Button
            key={step}
            size="xl"
            variant={variant}
            onClick={() => onStep(step)}
        >
            {t(`panel.buttons.${label}`)}
        </Button>
    );
    const steps = ((): React.ReactNode[] => {
        switch (stage) {
            case 'awaiting_driver':
                return [button('assign')];
            case 'assigned':
                return [
                    attempt === null ? null : (
                        <Form
                            key="dispatch"
                            {...merchant.delivery.dispatch.store.form(
                                attempt.public_id,
                            )}
                            options={{ preserveScroll: true }}
                            className="contents"
                        >
                            {({ processing }) => (
                                <Button
                                    type="submit"
                                    size="xl"
                                    loading={processing}
                                >
                                    {t('panel.buttons.dispatch')}
                                </Button>
                            )}
                        </Form>
                    ),
                    attempt?.sms_status === 'failed'
                        ? button('resend', 'outline')
                        : null,
                    button('assign', 'ghost', 'reassign'),
                ];
            case 'with_driver':
                return [button('code'), button('failure', 'outline')];
            case 'failed':
                return [button('reschedule'), button('return', 'outline')];
            case 'awaiting_cash':
                return [button('cash')];
            case 'in_branch':
                return [button('handover')];
            default:
                return [];
        }
    })();

    if (stage === 'done') {
        return null;
    }

    return (
        <>
            <p className="text-center text-xs font-medium text-foreground-secondary">
                {t(`panel.notes.${stage}`)}
            </p>
            {steps}
        </>
    );
}
