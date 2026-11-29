import { Form, Link } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

import { Button, buttonVariants } from '@/components/ui/button';
import merchant from '@/routes/merchant';

import { DialogError } from './dialog-error';
import type { OrderDetails } from './types';

/**
 * The way forward from a held order (MW-3.4): a changed limit «اطلب رفع حد للزبون» (MW-8) then back; sold out «تحويل
 * إلى فرع الظهرة» then «رفض الطلب»; the bank not answering «إعادة المحاولة الآن» then back; any other cause «رفض
 * الطلب». Those who may not answer only go back.
 */
export function HoldActions({
    order,
    canRespond,
    onReject,
    onClose,
}: {
    order: OrderDetails;
    canRespond: boolean;
    onReject: () => void;
    onClose: () => void;
}) {
    const { t } = useTranslation('orders');
    const reason = order.hold?.reason;
    const target = order.hold?.transfer_branches[0];
    const submit = (
        form: ReturnType<typeof merchant.orders.resumption.store.form>,
        label: string,
        data = {},
    ) => (
        <Form
            {...form}
            transform={() => data}
            options={{ preserveScroll: true }}
            className="flex flex-col gap-2.5"
        >
            {({ processing, errors }) => (
                <>
                    <DialogError message={errors.order ?? errors.branch} />
                    <Button type="submit" size="xl" loading={processing}>
                        {label}
                    </Button>
                </>
            )}
        </Form>
    );
    const rejects =
        canRespond &&
        reason !== 'capacity_changed' &&
        reason !== 'bank_unreachable';

    return (
        <div className="flex flex-col gap-2.5 pt-3 pb-8.5">
            {canRespond && reason === 'capacity_changed' && (
                <Link
                    href={merchant.limitRequests.url({
                        query: { order: order.public_id },
                    })}
                    className={buttonVariants({ size: 'xl' })}
                >
                    {t('holds.capacity_changed.action')}
                </Link>
            )}
            {canRespond &&
                reason === 'bank_unreachable' &&
                submit(
                    merchant.orders.resumption.store.form(order.public_id),
                    t('holds.bank_unreachable.retry'),
                )}
            {canRespond &&
                reason === 'out_of_stock' &&
                target !== undefined &&
                submit(
                    merchant.orders.transfer.store.form(order.public_id),
                    t('holds.out_of_stock.transfer', { branch: target.name }),
                    {
                        branch: target.public_id,
                    },
                )}
            <Button
                type="button"
                size="xl"
                variant="ghost"
                className={
                    rejects ? 'text-destructive-subtle-foreground' : undefined
                }
                onClick={rejects ? onReject : onClose}
            >
                {t(rejects ? 'holds.out_of_stock.reject' : 'holds.back')}
            </Button>
        </div>
    );
}
