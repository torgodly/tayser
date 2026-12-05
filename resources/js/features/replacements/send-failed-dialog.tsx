import { AlertCircleIcon } from '@hugeicons/core-free-icons';
import { useTranslation } from 'react-i18next';

import { ResultDialog } from '@/components/result-dialog';
import { ResultPanel } from '@/components/result-panel';
import { Button } from '@/components/ui/button';

import type { Decision } from './use-decision';

/**
 * «خطأ» (MW-5.4 «تعذّر إرسال قرار الفحص»): the server failed to deliver the decision; it was kept, so «إعادة المحاولة»
 * sends it again and «العودة إلى الاستبدال» leaves it.
 */
export function SendFailedDialog({
    decision,
    onBack,
}: {
    decision: Decision;
    onBack: () => void;
}) {
    const { t } = useTranslation('replacements');

    return (
        <ResultDialog
            title={t('send_failed.title')}
            open={decision.failed}
            focusStep
            onOpenChange={(open) => !open && decision.dismissFailure()}
            actions={
                <>
                    <Button
                        size="xl"
                        loading={decision.processing}
                        onClick={decision.retry}
                    >
                        {t('send_failed.retry')}
                    </Button>
                    <Button
                        size="xl"
                        variant="ghost"
                        onClick={() => {
                            decision.dismissFailure();
                            onBack();
                        }}
                    >
                        {t('common.back_to_list')}
                    </Button>
                </>
            }
        >
            <ResultPanel
                icon={AlertCircleIcon}
                tone="danger"
                title={t('send_failed.heading')}
                description={t('send_failed.description')}
                live
                className="pt-25"
            />
        </ResultDialog>
    );
}
