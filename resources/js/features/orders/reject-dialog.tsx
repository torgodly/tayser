import { Form } from '@inertiajs/react';
import { useId } from 'react';
import { useTranslation } from 'react-i18next';

import { ResultDialog } from '@/components/result-dialog';
import { SummaryList } from '@/components/summary-list';
import { Field, FieldError, FieldLabel } from '@/components/ui/field';
import { Textarea } from '@/components/ui/textarea';
import merchant from '@/routes/merchant';

import { DecisionButtons } from './decision-buttons';
import { useDeadlinePassed } from './use-deadline-passed';
import type { OrderDetails, RejectionReason } from './types';

/**
 * «رفض طلب سالم؟» (MW-3.2 «تأكيد الرفض» 4148:57912): the customer is told the reason, gets the available amount back
 * at once, and the reservation is cancelled; it cannot be undone. The order and the reason as divided rows, a note for
 * «سبب آخر» (it reaches the customer), then «رفض الطلب» (Danger) over «تراجع». Also rejects an order on hold.
 */
export function RejectDialog({
    order,
    reason,
    onClose,
}: {
    order: OrderDetails;
    reason: RejectionReason;
    onClose: () => void;
}) {
    const { t } = useTranslation('orders');
    const noteId = useId();
    const passed = useDeadlinePassed(order);

    return (
        <ResultDialog
            title={t('reject.title', { name: order.customer_first_name })}
            open
            focusStep
            onOpenChange={(open) => !open && onClose()}
        >
            <p className="text-sm text-foreground-secondary">
                {t('reject.description')}
            </p>
            <SummaryList
                cells
                entries={[
                    {
                        id: 'order',
                        label: t('reject.order'),
                        value: <bdi>{order.reference}</bdi>,
                    },
                    {
                        id: 'reason',
                        label: t('reject.reason'),
                        value: t(`reasons.${reason}`),
                    },
                ]}
            />
            <Form
                {...merchant.orders.rejection.store.form(order.public_id)}
                transform={(data) => ({ ...data, reason })}
                options={{ preserveScroll: true }}
                className="flex flex-col gap-2.5 pt-3"
            >
                {({ processing, errors }) => (
                    <>
                        {reason === 'other' && (
                            <Field
                                invalid={errors.reason !== undefined}
                                required
                            >
                                <FieldLabel htmlFor={noteId}>
                                    {t('reject.note')}
                                </FieldLabel>
                                <Textarea
                                    id={noteId}
                                    name="note"
                                    required
                                    minLength={5}
                                    maxLength={500}
                                    placeholder={t('reject.note_placeholder')}
                                />
                                <FieldError>{errors.reason}</FieldError>
                            </Field>
                        )}
                        <DecisionButtons
                            confirm={t('reject.confirm')}
                            disabled={passed}
                            destructive
                            processing={processing}
                            error={
                                errors.order ??
                                (reason === 'other' ? undefined : errors.reason)
                            }
                            onBack={onClose}
                        />
                    </>
                )}
            </Form>
        </ResultDialog>
    );
}
