import { useTranslation } from 'react-i18next';

import {
    Alert,
    AlertAction,
    AlertActions,
    AlertDescription,
    AlertTitle,
} from '@/components/ui/alert';

/**
 * «تنبيه سعر» (MW-2.0 4103:43087): a price moved more than 30%. The save waits for the merchant: «تأكيد السعر»
 * saves it anyway, «تعديل السعر» goes back to the field. It never blocks publishing.
 */
export function LargePriceAlert({
    name,
    message,
    processing,
    onConfirm,
    onEdit,
}: {
    name: string;
    message: string;
    processing: boolean;
    onConfirm: () => void;
    onEdit: () => void;
}) {
    const { t } = useTranslation('products');

    return (
        <Alert tone="danger" urgent>
            <AlertTitle>{t('price_warning.title', { name })}</AlertTitle>
            <AlertDescription>{message}</AlertDescription>
            <AlertActions>
                <AlertAction
                    variant="primary"
                    disabled={processing}
                    onClick={onConfirm}
                >
                    {t('price_warning.confirm')}
                </AlertAction>
                <AlertAction variant="secondary" onClick={onEdit}>
                    {t('price_warning.edit')}
                </AlertAction>
            </AlertActions>
        </Alert>
    );
}
