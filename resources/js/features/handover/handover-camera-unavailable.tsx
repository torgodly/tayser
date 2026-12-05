import { Camera01Icon } from '@hugeicons/core-free-icons';
import { useTranslation } from 'react-i18next';

import { ResultDialogActions } from '@/components/result-dialog';
import { ResultPanel } from '@/components/result-panel';
import { Button } from '@/components/ui/button';
import { formatNumber } from '@/lib/format';

/**
 * «الكاميرا غير متاحة» (MW-1.4 4132:42301): the camera is refused or missing, so the seller allows it and tries again
 * («فتح الإعدادات» asks the browser once more) or types the code by hand.
 */
export function HandoverCameraUnavailable({
    length,
    onRetry,
    onManual,
}: {
    length: number;
    onRetry: () => void;
    onManual: () => void;
}) {
    const { t, i18n } = useTranslation('handover');

    return (
        <ResultPanel
            icon={Camera01Icon}
            tone="warning"
            title={t('camera.unavailable_title')}
            description={t('camera.unavailable_description', {
                count: length,
                digits: formatNumber(length, i18n.language),
            })}
            className="pt-4"
        >
            <ResultDialogActions>
                <Button size="xl" onClick={onRetry}>
                    {t('camera.settings')}
                </Button>
                <Button size="xl" variant="ghost" onClick={onManual}>
                    {t('camera.manual')}
                </Button>
            </ResultDialogActions>
        </ResultPanel>
    );
}
