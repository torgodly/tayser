import { useTranslation } from 'react-i18next';

import { ResultDialog } from '@/components/result-dialog';
import { Button } from '@/components/ui/button';
import merchant from '@/routes/merchant';

import { DialogError } from './dialog-error';
import { SendFailedDialog } from './send-failed-dialog';
import type { ReplacementDetails } from './types';
import { useDecision } from './use-decision';

/**
 * «توجيه لضمان الوكيل؟» (MW-5.4 «خارج المدة»): the out-of-window request is closed and the customer is sent to the
 * agent's warranty; it cannot be disputed.
 */
export function WarrantyDialog({
    request,
    onBack,
    onClose,
}: {
    request: ReplacementDetails;
    onBack: () => void;
    onClose: () => void;
}) {
    const { t } = useTranslation('replacements');
    const decision = useDecision(
        merchant.exchanges.rejection.store.url(request.public_id),
    );

    return (
        <ResultDialog
            title={t('reject.warranty_title')}
            open
            focusStep
            alert
            onOpenChange={(open) => !open && onClose()}
            actions={
                <>
                    <DialogError
                        message={
                            decision.error('reason') ??
                            decision.error('request')
                        }
                    />
                    <Button
                        size="xl"
                        loading={decision.processing}
                        onClick={() =>
                            decision.send({ reason: 'agent_warranty' })
                        }
                    >
                        {t('reject.warranty_confirm')}
                    </Button>
                    <Button size="xl" variant="ghost" onClick={onBack}>
                        {t('common.back')}
                    </Button>
                </>
            }
        >
            <p className="text-sm text-foreground-secondary">
                {t('reject.warranty_description')}
            </p>
            <SendFailedDialog decision={decision} onBack={onClose} />
        </ResultDialog>
    );
}
