import { Form } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

import { ResultDialog } from '@/components/result-dialog';
import { SummaryList } from '@/components/summary-list';
import merchant from '@/routes/merchant';

import { DecisionButtons } from './decision-buttons';
import { useDeadlinePassed } from './use-deadline-passed';
import { shortBranch } from './use-order-filters';
import type { OrderDetails } from './types';

/**
 * «تأكيد توفر الطلب» (MW-3.2 4148:56632): before accepting, each product with what the branch has («متوفر · 6») and the
 * branch the stock is reserved from; «تأكيد القبول» accepts, «تراجع» goes back to the panel. A hold or a passed
 * deadline comes back as the error under the rows.
 */
export function AcceptDialog({
    order,
    onClose,
}: {
    order: OrderDetails;
    onClose: () => void;
}) {
    const { t } = useTranslation('orders');
    const lines = order.items.filter((item) => item.status !== 'rejected');
    const passed = useDeadlinePassed(order);

    return (
        <ResultDialog
            title={t('accept.title')}
            open
            focusStep
            onOpenChange={(open) => !open && onClose()}
        >
            <p className="text-sm text-foreground-secondary">
                {t('accept.description', { branch: order.branch.name })}
            </p>
            <SummaryList
                cells
                entries={[
                    ...lines.map((item) => ({
                        id: item.public_id,
                        label: item.name,
                        value:
                            item.available === null
                                ? ''
                                : t('accept.available', {
                                      count: item.available,
                                  }),
                    })),
                    {
                        id: 'branch',
                        label: t('accept.branch'),
                        value: shortBranch(order.branch.name),
                    },
                ]}
            />
            <Form
                {...merchant.orders.acceptance.store.form(order.public_id)}
                options={{ preserveScroll: true }}
                className="flex flex-col gap-2.5 pt-3"
            >
                {({ processing, errors }) => (
                    <>
                        <DecisionButtons
                            confirm={t('accept.confirm')}
                            disabled={passed}
                            processing={processing}
                            error={errors.order}
                            onBack={onClose}
                        />
                    </>
                )}
            </Form>
        </ResultDialog>
    );
}
