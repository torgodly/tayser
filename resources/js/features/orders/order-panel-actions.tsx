import { useTranslation } from 'react-i18next';

import { Button } from '@/components/ui/button';

import { PrepareActions } from './prepare-actions';

export type PanelStage = 'decide' | 'prepare' | 'partial' | 'handover' | 'none';

export type PanelStep = 'accept' | 'reasons' | 'ready' | 'handover';

/**
 * The panel's decision bar (4148:54423, py12 gap10): a centred Body/SM note over full-width 52 px buttons. A new order:
 * «قبول الطلب» and «رفض أو رفض جزئي» (just «رفض الطلب» for one product), with «يُبلَّغ الزبون بقرارك فوراً» (cash:
 * «لا تسلّم قبل تحصيل المبلغ كاملاً»); once the deadline passed both are off and the note says why. In preparation:
 * «جاهز للتسليم»; ready: «تسليم برمز الاستلام»; partly accepted, «بدء التجهيز» once the owner allows preparing before
 * the customer confirms (operations setting `prepare_before_customer_confirms`). Staff without `can.respond` (sellers while `sellers_respond_to_orders` is off) only read the order.
 */
export function OrderPanelActions({
    stage,
    cash,
    single,
    canRespond,
    canHandOver,
    canPreparePartial = false,
    order = '',
    deadlinePassed,
    onStep,
}: {
    stage: PanelStage;
    cash: boolean;
    single: boolean;
    canRespond: boolean;
    canHandOver: boolean;
    canPreparePartial?: boolean;
    order?: string;
    deadlinePassed: boolean;
    onStep: (step: PanelStep) => void;
}) {
    const { t } = useTranslation('orders');
    const note = (text: string) => (
        <p
            role={deadlinePassed ? 'alert' : undefined}
            className="text-center text-xs font-medium text-foreground-secondary"
        >
            {text}
        </p>
    );

    if (stage === 'decide' && canRespond) {
        return (
            <>
                {note(
                    t(
                        deadlinePassed
                            ? 'panel.notes.deadline_passed'
                            : cash
                              ? 'panel.notes.cash'
                              : 'panel.notes.decide',
                    ),
                )}
                <Button
                    size="xl"
                    disabled={deadlinePassed}
                    onClick={() => onStep('accept')}
                >
                    {t('panel.buttons.accept')}
                </Button>
                <Button
                    size="xl"
                    variant="outline"
                    disabled={deadlinePassed}
                    onClick={() => onStep('reasons')}
                >
                    {t(
                        single
                            ? 'panel.buttons.reject'
                            : 'panel.buttons.reject_or_partial',
                    )}
                </Button>
            </>
        );
    }

    if (stage === 'prepare' && canRespond) {
        return (
            <>
                {note(t('panel.notes.ready'))}
                <Button size="xl" onClick={() => onStep('ready')}>
                    {t('panel.buttons.ready')}
                </Button>
            </>
        );
    }

    if (stage === 'partial' && canRespond && canPreparePartial) {
        return <PrepareActions order={order} waiting={false} />;
    }

    if (stage === 'handover' && canHandOver) {
        return (
            <>
                {note(t('panel.notes.handover'))}
                <Button size="xl" onClick={() => onStep('handover')}>
                    {t('panel.buttons.handover')}
                </Button>
            </>
        );
    }

    return stage === 'decide' ? note(t('panel.notes.view_only')) : null;
}
