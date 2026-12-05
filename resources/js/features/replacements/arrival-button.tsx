import { useTranslation } from 'react-i18next';

import { Button } from '@/components/ui/button';
import merchant from '@/routes/merchant';

import { DialogError } from './dialog-error';
import { SendFailedDialog } from './send-failed-dialog';
import { useDecision } from './use-decision';

/** «وصل المنتج للفرع»: records the product's arrival at once (the inspection's 2 business days start); a toast says so. */
export function ArrivalButton({
    request,
    onBack,
}: {
    request: string;
    onBack: () => void;
}) {
    const { t } = useTranslation('replacements');
    const arrival = useDecision(merchant.exchanges.arrival.store.url(request));

    return (
        <>
            <DialogError message={arrival.error('request')} />
            <Button
                size="xl"
                loading={arrival.processing}
                onClick={() => arrival.send()}
            >
                {t('panel.buttons.arrived')}
            </Button>
            <SendFailedDialog decision={arrival} onBack={onBack} />
        </>
    );
}
