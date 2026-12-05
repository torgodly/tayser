import { Form } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

import {
    ResultDialog,
    ResultDialogActions,
    resultDialogActions,
} from '@/components/result-dialog';
import { ResultPanel } from '@/components/result-panel';
import { SummaryList } from '@/components/summary-list';
import { Button } from '@/components/ui/button';
import merchant from '@/routes/merchant';

import { outcome } from './delivery-outcomes';
import type { DeliveryResult } from './types';

/**
 * A step's result window: the outcome, its rows and the next step. After «تعذّر إرسال الرسالة» «إعادة إرسال الرسالة»
 * texts the driver again and «سأتصل به» closes; after a cash order's handover «استلام الكاش من السائق» opens the cash
 * window; otherwise «تم» or «العودة إلى الطلبات».
 */
export function DeliveryResultDialog({
    result,
    onCash,
    onClose,
}: {
    result: DeliveryResult;
    onCash: () => void;
    onClose: () => void;
}) {
    const { t, i18n } = useTranslation('delivery');
    const content = outcome(t, result, i18n.language);
    const smsFailed =
        result.kind === 'assigned' && result.sms_status === 'failed';
    const cashNext = result.kind === 'delivered' && result.cash_amount != null;
    const done = ['assigned', 'cash_discrepancy'].includes(result.kind)
        ? 'results.done'
        : 'results.back';
    const close = (
        <Button
            type="button"
            size="xl"
            variant={smsFailed || cashNext ? 'ghost' : 'default'}
            onClick={onClose}
        >
            {t(smsFailed ? 'results.sms_failed.call' : done)}
        </Button>
    );

    return (
        <ResultDialog
            title={content.title}
            open
            focusStep
            alert={smsFailed}
            onOpenChange={(open) => !open && onClose()}
        >
            <ResultPanel
                icon={content.icon}
                tone={content.tone}
                title={content.heading}
                description={content.description}
            />
            <SummaryList entries={content.entries} />
            {smsFailed && result.delivery !== undefined ? (
                <Form
                    {...merchant.delivery.text.store.form(result.delivery)}
                    options={{ preserveScroll: true }}
                    className={resultDialogActions()}
                >
                    {({ processing }) => (
                        <>
                            <Button
                                type="submit"
                                size="xl"
                                loading={processing}
                            >
                                {t('results.sms_failed.resend')}
                            </Button>
                            {close}
                        </>
                    )}
                </Form>
            ) : (
                <ResultDialogActions>
                    {cashNext && (
                        <Button type="button" size="xl" onClick={onCash}>
                            {t('results.delivered.cash')}
                        </Button>
                    )}
                    {close}
                </ResultDialogActions>
            )}
        </ResultDialog>
    );
}
