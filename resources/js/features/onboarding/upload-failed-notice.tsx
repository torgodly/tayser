import { WifiOff01Icon } from '@hugeicons/core-free-icons';
import { useTranslation } from 'react-i18next';

import { ResultPanel } from '@/components/result-panel';
import { Button } from '@/components/ui/button';
import { OnboardingFrame } from '@/features/onboarding/onboarding-frame';

/**
 * MW-0.4 «تعذّر رفع المستند» (4128:40683): the connection dropped during an upload; the step and the data are kept,
 * «إعادة المحاولة» sends the same file again and «لاحقاً» returns to the step.
 */
export function UploadFailedNotice({
    document,
    onRetry,
    onLater,
}: {
    document: string;
    onRetry: () => void;
    onLater: () => void;
}) {
    const { t } = useTranslation('onboarding');

    return (
        <OnboardingFrame title={t('documents.failed_title')} variant="review">
            <ResultPanel
                layout="screen"
                tone="warning"
                icon={WifiOff01Icon}
                title={t('documents.failed_title')}
                description={t('documents.failed_description', { document })}
                live
                actions={
                    <>
                        <Button size="lg" onClick={onRetry}>
                            {t('documents.try_again')}
                        </Button>
                        <Button variant="ghost" size="lg" onClick={onLater}>
                            {t('documents.later')}
                        </Button>
                    </>
                }
            />
        </OnboardingFrame>
    );
}
