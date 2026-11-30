import { router } from '@inertiajs/react';
import { useId, useState, type FormEvent } from 'react';
import { useTranslation } from 'react-i18next';

import { Button } from '@/components/ui/button';
import { formatMoney, formatNumber } from '@/lib/format';
import merchant from '@/routes/merchant';

import { LinkPhoneField } from './link-phone-field';
import { LINK_CODE_MINUTES } from './link-qr-panel';
import type { SaleDetails } from './types';

type LinkPhonePanelProps = {
    sale: SaleDetails;
    /** The number being sent, kept by the page to send the sign-up link or retry the check again. */
    onSend: (phone: string) => void;
    /** The bank's check did not answer (a server or network failure): the cart is kept (4132:41170). */
    onUnreachable: () => void;
};

/**
 * «ربط الزبون · رقم الهاتف» (MW-1.2 4113:18709): the customer's number; the cart is checked against their limit and,
 * within it, sent to their app. Every outcome then shows in its own panel.
 */
export function LinkPhonePanel({
    sale,
    onSend,
    onUnreachable,
}: LinkPhonePanelProps) {
    const { t, i18n } = useTranslation('sales');
    const id = useId();
    const [phone, setPhone] = useState('');
    const [error, setError] = useState<string | undefined>();
    const [processing, setProcessing] = useState(false);
    const submit = (event: FormEvent) => {
        event.preventDefault();

        if (phone.trim() === '') {
            setError(t('link.phone_required'));

            return;
        }

        onSend(phone);
        router.post(
            merchant.sales.link.store.url(sale.public_id),
            { phone },
            {
                preserveScroll: true,
                preserveState: true,
                onStart: () => setProcessing(true),
                onFinish: () => setProcessing(false),
                onError: (errors) =>
                    setError(errors.phone ?? Object.values(errors)[0]),
                onHttpException: () => {
                    onUnreachable();

                    return false;
                },
                onNetworkError: () => {
                    onUnreachable();

                    return false;
                },
            },
        );
    };

    return (
        <form onSubmit={submit} noValidate className="flex flex-col gap-4">
            <LinkPhoneField
                id={id}
                value={phone}
                error={error}
                onChange={setPhone}
            />
            <div className="flex flex-col gap-1">
                <p className="text-base font-bold text-foreground">
                    {t('link.phone_title')}
                </p>
                <p className="text-xs text-foreground-secondary">
                    {t('link.phone_caption', {
                        reference: sale.reference,
                        amount: formatMoney(sale.amount, i18n.language),
                        minutes: formatNumber(LINK_CODE_MINUTES, i18n.language),
                    })}
                </p>
            </div>
            <Button
                type="submit"
                size="xl"
                variant={phone.trim() === '' ? 'tinted' : 'default'}
                loading={processing}
            >
                {t('link.send')}
            </Button>
        </form>
    );
}
