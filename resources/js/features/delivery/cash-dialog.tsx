import { useForm } from '@inertiajs/react';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';

import { FormMessage } from '@/components/form-message';
import { ResultDialog, ResultDialogActions } from '@/components/result-dialog';
import { SummaryList } from '@/components/summary-list';
import { Button } from '@/components/ui/button';
import { focusFirstError } from '@/lib/focus-first-error';
import { formatAmountInput, formatMoney } from '@/lib/format';
import merchant from '@/routes/merchant';

import { CashAmountForm } from './cash-amount-form';
import { driverFirstName } from './delivery-text';
import type { CashRecord } from './types';

/**
 * «استلام الكاش من فرج» (MW-4.3 4159:64398): count the money in front of the driver, the order, the amount due and the
 * driver (divided rows), «استلمت 3,410.00 د.ل كاملاً» or «المبلغ مختلف». Figma does not draw the amount step; it is the
 * kit's money field, and a shortage is recorded on the driver («فرق في الكاش»).
 */
export function CashDialog({
    cash,
    reference,
    onClose,
}: {
    cash: CashRecord;
    reference: string;
    onClose: () => void;
}) {
    const { t, i18n } = useTranslation('delivery');
    const [different, setDifferent] = useState(false);
    const form = useForm<{ received_amount: string; order?: string }>({
        received_amount: '',
    });
    const due = formatMoney(cash.expected_amount, i18n.language);
    const send = (amount: string) => {
        form.transform(() => ({ received_amount: amount }));
        form.post(merchant.delivery.cash.store.url(cash.public_id), {
            preserveScroll: true,
            onError: () => focusFirstError(),
        });
    };

    return (
        <ResultDialog
            title={t('cash.title', { driver: driverFirstName(cash.driver) })}
            open
            focusStep
            onOpenChange={(open) => !open && onClose()}
        >
            <p className="text-sm text-foreground-secondary">
                {t('cash.description')}
            </p>
            <SummaryList
                divided
                className="bg-transparent px-0"
                entries={[
                    {
                        id: 'order',
                        label: t('cash.order'),
                        value: <bdi>{reference}</bdi>,
                    },
                    { id: 'due', label: t('cash.due'), value: due },
                    {
                        id: 'driver',
                        label: t('cash.driver'),
                        value: cash.driver?.short_name ?? '',
                    },
                ]}
            />
            {different ? (
                <CashAmountForm
                    value={form.data.received_amount}
                    placeholder={formatAmountInput(cash.expected_amount)}
                    due={due}
                    error={form.errors.received_amount}
                    processing={form.processing}
                    onChange={(value) => form.setData('received_amount', value)}
                    onSubmit={() => send(form.data.received_amount)}
                    onBack={() => setDifferent(false)}
                />
            ) : (
                <ResultDialogActions spacing="form">
                    {form.errors.order !== undefined && (
                        <FormMessage>{form.errors.order}</FormMessage>
                    )}
                    <Button
                        type="button"
                        size="xl"
                        loading={form.processing}
                        onClick={() =>
                            send(formatAmountInput(cash.expected_amount))
                        }
                    >
                        {t('cash.full', { amount: due })}
                    </Button>
                    <Button
                        type="button"
                        size="xl"
                        variant="ghost"
                        onClick={() => setDifferent(true)}
                    >
                        {t('cash.different')}
                    </Button>
                </ResultDialogActions>
            )}
        </ResultDialog>
    );
}
