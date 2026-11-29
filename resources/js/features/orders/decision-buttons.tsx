import { useTranslation } from 'react-i18next';

import { Button } from '@/components/ui/button';

import { DialogError } from './dialog-error';

/**
 * The foot of a decision window (MW-3.2, MW-3.3, MW-3.4): the server's refusal if any, the full-width xl action that
 * submits the window's form (Danger for a rejection) and the ghost way back («تراجع» unless named).
 */
export function DecisionButtons({
    confirm,
    processing,
    error,
    onBack,
    back,
    destructive = false,
    disabled = false,
}: {
    confirm: string;
    processing: boolean;
    error: string | undefined;
    onBack: () => void;
    back?: string;
    destructive?: boolean;
    disabled?: boolean;
}) {
    const { t } = useTranslation('orders');

    return (
        <>
            <DialogError message={error} />
            <Button
                type="submit"
                size="xl"
                variant={destructive ? 'destructive' : 'default'}
                loading={processing}
                disabled={disabled}
            >
                {confirm}
            </Button>
            <Button type="button" size="xl" variant="ghost" onClick={onBack}>
                {back ?? t('common.back')}
            </Button>
        </>
    );
}
