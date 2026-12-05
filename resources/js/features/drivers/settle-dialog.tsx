import { Form } from '@inertiajs/react';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';

import { ChoiceList } from '@/components/choice-list';
import { FormMessage } from '@/components/form-message';
import { ResultDialog, ResultDialogActions } from '@/components/result-dialog';
import { Button } from '@/components/ui/button';
import { formatMoney } from '@/lib/format';
import merchant from '@/routes/merchant';

import type { DriverCash } from './types';

type Method = 'handed_over' | 'deducted_by_agreement';

/**
 * «تسوية فرق الكاش» (MW-4.4 4160:69136): the order the difference came from, how it was settled («سلّم السائق المبلغ
 * نقداً» with the amount, or «خُصم من مستحقاته بالاتفاق»), saved to the audit log with the actor's name and posted to
 * the store's books. Figma's third choice «خطأ في العدّ · لا فرق» has no backend capability yet (ADR 0006 Fulfilment
 * §7 knows only these two), so it is not offered.
 */
export function SettleDialog({
    cash,
    onClose,
}: {
    cash: DriverCash;
    onClose: () => void;
}) {
    const { t, i18n } = useTranslation('drivers');
    const [method, setMethod] = useState<Method>('handed_over');
    const amount = formatMoney(
        (cash.cash_shortfall ?? 0) + (cash.cash_surplus ?? 0),
        i18n.language,
    );

    return (
        <ResultDialog
            title={t('settle.title')}
            open
            focusStep
            onOpenChange={(open) => !open && onClose()}
        >
            <Form
                {...merchant.delivery.cash.settlement.store.form(
                    cash.public_id,
                )}
                transform={(data) => ({ ...data, method })}
                options={{ preserveScroll: true }}
                onSuccess={onClose}
                className="flex flex-col gap-4"
            >
                {({ processing, errors }) => (
                    <>
                        <p className="text-sm text-foreground-secondary">
                            {t('settle.description', {
                                reference: cash.order.reference,
                            })}
                        </p>
                        <ChoiceList
                            label={t('settle.title')}
                            chosen={method}
                            onChoose={setMethod}
                            choices={[
                                {
                                    value: 'handed_over',
                                    label: t('settle.handed_over'),
                                    description: amount,
                                },
                                {
                                    value: 'deducted_by_agreement',
                                    label: t('settle.deducted_by_agreement'),
                                },
                            ]}
                        />
                        {(errors.method ?? errors.order) !== undefined && (
                            <FormMessage>
                                {errors.method ?? errors.order}
                            </FormMessage>
                        )}
                        <ResultDialogActions spacing="form">
                            <Button
                                type="submit"
                                size="xl"
                                loading={processing}
                            >
                                {t('settle.confirm')}
                            </Button>
                            <Button
                                type="button"
                                size="xl"
                                variant="ghost"
                                onClick={onClose}
                            >
                                {t('settle.back')}
                            </Button>
                        </ResultDialogActions>
                    </>
                )}
            </Form>
        </ResultDialog>
    );
}
