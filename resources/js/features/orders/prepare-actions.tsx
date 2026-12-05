import { Form } from '@inertiajs/react';
import { useId, type ReactNode } from 'react';
import { useTranslation } from 'react-i18next';

import { Button } from '@/components/ui/button';
import merchant from '@/routes/merchant';

/**
 * «بدء التجهيز» (MW-3.2 «تم القبول» 4148:57413, «تم الرفض الجزئي» 4148:58392): starts preparing the order, then the
 * rest of the window's actions (`children`, «العودة إلى الطلبات»). After a partial acceptance it waits for the customer
 * to confirm the remainder unless the owner allowed preparing first (operations setting `prepare_before_customer_confirms`): the
 * button stays, turned off, with «بانتظار تأكيد الزبون للباقي».
 */
export function PrepareActions({
    order,
    waiting,
    onPrepared,
    children,
}: {
    order: string;
    waiting: boolean;
    onPrepared?: () => void;
    children?: ReactNode;
}) {
    const { t } = useTranslation('orders');
    const noteId = useId();

    if (waiting) {
        return (
            <div className="flex flex-col gap-2.5 pt-3">
                <p
                    id={noteId}
                    className="text-center text-xs font-medium text-foreground-secondary"
                >
                    {t('results.awaiting_customer')}
                </p>
                <Button
                    type="button"
                    size="xl"
                    disabled
                    aria-describedby={noteId}
                >
                    {t('results.start_preparing')}
                </Button>
                {children}
            </div>
        );
    }

    return (
        <Form
            {...merchant.orders.preparation.store.form(order)}
            options={{ preserveScroll: true }}
            onSuccess={onPrepared}
            className="flex flex-col gap-2.5 pt-3"
        >
            {({ processing }) => (
                <>
                    <Button type="submit" size="xl" loading={processing}>
                        {t('results.start_preparing')}
                    </Button>
                    {children}
                </>
            )}
        </Form>
    );
}
