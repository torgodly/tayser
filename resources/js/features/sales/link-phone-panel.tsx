import { ArrowDown01Icon } from '@hugeicons/core-free-icons';
import { router } from '@inertiajs/react';
import { useId, useState, type FormEvent } from 'react';
import { useTranslation } from 'react-i18next';

import { Button } from '@/components/ui/button';
import { Field, FieldError, FieldLabel } from '@/components/ui/field';
import { Icon } from '@/components/ui/icon';
import {
    InputGroup,
    InputGroupAddon,
    InputGroupInput,
    InputGroupSeparator,
    InputGroupText,
} from '@/components/ui/input-group';
import { formatMoney } from '@/lib/format';
import merchant from '@/routes/merchant';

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
        <form onSubmit={submit} className="flex flex-col gap-4">
            <Field invalid={error !== undefined}>
                <FieldLabel htmlFor={id} required>
                    {t('link.phone_label')}
                </FieldLabel>
                <InputGroup>
                    <InputGroupInput
                        id={id}
                        name="phone"
                        type="tel"
                        dir="ltr"
                        inputMode="tel"
                        autoComplete="off"
                        autoFocus
                        required
                        value={phone}
                        onChange={(event) => setPhone(event.target.value)}
                        aria-invalid={error !== undefined || undefined}
                    />
                    <InputGroupAddon align="inline-end">
                        <InputGroupSeparator />
                        <InputGroupText
                            dir="ltr"
                            className="gap-2 font-medium text-foreground"
                        >
                            {t('link.country_code')}
                            <Icon
                                icon={ArrowDown01Icon}
                                size="xs"
                                className="text-icon-secondary"
                            />
                        </InputGroupText>
                    </InputGroupAddon>
                </InputGroup>
                {error !== undefined && <FieldError>{error}</FieldError>}
            </Field>
            <div className="flex flex-col gap-1">
                <p className="text-base font-bold text-foreground">
                    {t('link.phone_title')}
                </p>
                <p className="text-xs text-foreground-secondary">
                    {t('link.phone_caption', {
                        reference: sale.reference,
                        amount: formatMoney(sale.amount, i18n.language),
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
