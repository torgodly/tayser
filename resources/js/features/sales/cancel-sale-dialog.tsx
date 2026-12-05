import { Form } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

import { ResultDialog, resultDialogActions } from '@/components/result-dialog';
import { SummaryList } from '@/components/summary-list';
import { Button } from '@/components/ui/button';
import merchant from '@/routes/merchant';

import { customerName, saleSummary } from './sale-summary';
import type { SaleDetails } from './types';

/**
 * «إلغاء الطلب · تأكيد» (MW-1.2 4132:41966): before the customer confirms, the seller may cancel; the customer is told
 * in their app, nothing is reserved, and it cannot be undone. The rows are a divided list; «تراجع» has focus.
 */
export function CancelSaleDialog({
    sale,
    onClose,
}: {
    sale: SaleDetails;
    onClose: () => void;
}) {
    const { t } = useTranslation('sales');

    return (
        <ResultDialog
            title={t('cancel.title', {
                name: sale.customer?.first_name ?? customerName(t, sale),
            })}
            open
            onOpenChange={(open) => !open && onClose()}
        >
            <p className="text-sm text-foreground-secondary">
                {t('cancel.description')}
            </p>
            <SummaryList
                divided
                entries={saleSummary(t, sale, ['order', 'amount'])}
            />
            <Form
                {...merchant.sales.cancellation.store.form(sale.public_id)}
                options={{ preserveScroll: true }}
                className={resultDialogActions()}
            >
                {({ processing }) => (
                    <>
                        <Button
                            type="submit"
                            size="xl"
                            variant="destructive"
                            loading={processing}
                        >
                            {t('cancel.confirm')}
                        </Button>
                        <Button
                            type="button"
                            size="xl"
                            variant="ghost"
                            autoFocus
                            onClick={onClose}
                        >
                            {t('cancel.back')}
                        </Button>
                    </>
                )}
            </Form>
        </ResultDialog>
    );
}
