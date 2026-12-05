import { useForm } from '@inertiajs/react';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';

import { ChoiceList } from '@/components/choice-list';
import { FormMessage } from '@/components/form-message';
import { ResultDialog, resultDialogActions } from '@/components/result-dialog';
import merchant from '@/routes/merchant';

type Slot =
    | 'today_evening'
    | 'tomorrow_morning'
    | 'tomorrow_evening'
    | 'customer';

/** Where each window starts, in hours after midnight. */
const STARTS = {
    today_evening: [0, 17],
    tomorrow_morning: [1, 10],
    tomorrow_evening: [1, 16],
} as const;

function startOf(slot: keyof typeof STARTS, now: Date): Date {
    const [days, hour] = STARTS[slot];

    return new Date(
        now.getFullYear(),
        now.getMonth(),
        now.getDate() + days,
        hour,
    );
}

/**
 * «موعد المحاولة الثانية» (MW-4.2 4159:63344): this evening (while it is still ahead), tomorrow morning or evening, or
 * «يختار الزبون من تطبيقه», chosen as drawn (the customer's 24 hours from the failure run, then the second attempt
 * opens by itself).
 * A slot reschedules at once: the order waits for a driver again.
 */
export function RescheduleDialog({
    delivery,
    onCustomer,
    onClose,
}: {
    delivery: string;
    onCustomer: () => void;
    onClose: () => void;
}) {
    const { t } = useTranslation('delivery');
    const form = useForm<{ scheduled_for: string; order?: string }>({
        scheduled_for: '',
    });
    const [chosen, setChosen] = useState<Slot>('customer');
    const [now] = useState(() => new Date());
    const slots: Slot[] = [
        ...(startOf('today_evening', now) > now
            ? (['today_evening'] as const)
            : []),
        'tomorrow_morning',
        'tomorrow_evening',
        'customer',
    ];

    return (
        <ResultDialog
            title={t('reschedule.title')}
            open
            focusStep
            onOpenChange={(open) => !open && onClose()}
        >
            <ChoiceList
                className={resultDialogActions({ spacing: 'end' })}
                label={t('reschedule.title')}
                chosen={chosen}
                onChoose={(slot) => {
                    setChosen(slot);

                    if (slot === 'customer') {
                        onCustomer();

                        return;
                    }

                    const scheduled = startOf(slot, now).toISOString();
                    form.transform(() => ({ scheduled_for: scheduled }));
                    form.post(
                        merchant.delivery.reschedule.store.url(delivery),
                        { preserveScroll: true },
                    );
                }}
                choices={slots.map((slot) => ({
                    value: slot,
                    label: t(`reschedule.${slot}`),
                    disabled: form.processing,
                }))}
            />
            {(form.errors.scheduled_for ?? form.errors.order) !== undefined && (
                <FormMessage>
                    {form.errors.scheduled_for ?? form.errors.order}
                </FormMessage>
            )}
        </ResultDialog>
    );
}
