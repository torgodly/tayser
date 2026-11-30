import { Alert02Icon } from '@hugeicons/core-free-icons';
import { Link, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';

import { Alert, AlertDescription } from '@/components/ui/alert';
import { Button, buttonVariants } from '@/components/ui/button';
import { useFlashToast } from '@/hooks/use-flash-toast';
import merchant from '@/routes/merchant';

import type { SaleOutcomeKind } from './sale-outcome-sheet';
import type { SaleDetails } from './types';

/**
 * The outcome panel's actions (MW-1.2): confirmed → «تفاصيل الطلب» then a ghost «بيع جديد»; pending → «بيع جديد»;
 * over the limit → a tinted «بيع جديد», «اطلب رفع حد للزبون» when the store may (sent at once for the sale's
 * difference; a refusal shows the rules' reason above the buttons) and «إلغاء الطلب».
 */
export function SaleOutcomeActions({
    sale,
    kind,
    onNewSale,
    onCancel,
}: {
    sale: SaleDetails;
    kind: SaleOutcomeKind;
    onNewSale: () => void;
    onCancel: () => void;
}) {
    const { t } = useTranslation('sales');
    const refusal = usePage().props.errors.limit_increase;
    const [requesting, setRequesting] = useState(false);
    const variants = {
        confirmed: 'ghost',
        pending: 'default',
        over_limit: 'tinted',
    } as const;
    useFlashToast({ limit_increase_requested: t('over_limit.requested') });

    const requestIncrease = () =>
        router.post(
            merchant.sales.limitIncrease.store.url(sale.public_id),
            {},
            {
                preserveScroll: true,
                preserveState: true,
                onStart: () => setRequesting(true),
                onFinish: () => setRequesting(false),
                // The button leaves once the request is open: focus goes back to the outcome's heading.
                // After the sheet's focus guard, which reacts to the button leaving the page.
                onSuccess: () =>
                    window.setTimeout(
                        () =>
                            document
                                .querySelector<HTMLElement>(
                                    '[data-slot=sheet-content] [data-step-focus]',
                                )
                                ?.focus(),
                        50,
                    ),
            },
        );

    return (
        <div className="flex flex-col gap-2.5 pt-3">
            {kind === 'over_limit' && refusal !== undefined && (
                <Alert tone="danger" icon={Alert02Icon}>
                    <AlertDescription>{refusal}</AlertDescription>
                </Alert>
            )}
            {kind === 'confirmed' && sale.order !== null && (
                <Link
                    href={merchant.orders.url({
                        query: { order: sale.order.public_id },
                    })}
                    className={buttonVariants({ size: 'xl' })}
                >
                    {t('confirmed.details')}
                </Link>
            )}
            <Button size="xl" variant={variants[kind]} onClick={onNewSale}>
                {t('new_sale')}
            </Button>
            {kind === 'over_limit' &&
                sale.check?.can_request_limit_increase === true && (
                    <Button
                        size="xl"
                        variant="ghost"
                        loading={requesting}
                        onClick={requestIncrease}
                    >
                        {t('over_limit.limit_increase')}
                    </Button>
                )}
            {kind === 'over_limit' && (
                <Button size="xl" variant="ghost" onClick={onCancel}>
                    {t('cancel_order')}
                </Button>
            )}
        </div>
    );
}
