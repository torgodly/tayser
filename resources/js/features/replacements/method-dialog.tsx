import { useTranslation } from 'react-i18next';

import { ResultDialog } from '@/components/result-dialog';
import merchant from '@/routes/merchant';

import { ChoiceList } from './choice-list';
import { DialogError } from './dialog-error';
import { SendFailedDialog } from './send-failed-dialog';
import type { InspectionMethod, ReplacementDetails } from './types';
import { useDecision } from './use-decision';

/**
 * «كيف يصل المنتج للفحص؟» (MW-5.2): the customer brings it to the branch, or the store's driver collects it; picking
 * one accepts the request for inspection. For an out-of-window request it is the goodwill acceptance (MW-5.4).
 */
export function MethodDialog({
    request,
    onClose,
    onBack,
}: {
    request: ReplacementDetails;
    onClose: () => void;
    onBack: () => void;
}) {
    const { t } = useTranslation('replacements');
    const decision = useDecision(
        merchant.exchanges.acceptance.store.url(request.public_id),
    );
    const methods: InspectionMethod[] = [
        'customer_brings',
        'store_driver_collects',
    ];

    return (
        <ResultDialog
            title={t('method.title')}
            open
            focusStep
            onOpenChange={(open) => !open && onClose()}
        >
            {request.status === 'out_of_window' && (
                <p className="text-sm text-foreground-secondary">
                    {t('method.goodwill')}
                </p>
            )}
            <ChoiceList
                choices={methods.map((method) => ({
                    value: method,
                    label: t(`method.${method}`, {
                        branch: request.branch.name,
                    }),
                }))}
                chosen="customer_brings"
                disabled={decision.processing}
                onPick={(method) => decision.send({ method })}
            />
            <DialogError
                message={decision.error('method') ?? decision.error('request')}
            />
            <SendFailedDialog decision={decision} onBack={onBack} />
        </ResultDialog>
    );
}
