import { Link } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

import { Button, buttonVariants } from '@/components/ui/button';
import merchant from '@/routes/merchant';

import type { SaleOutcomeKind } from './sale-outcome-sheet';
import type { SaleDetails } from './types';

/**
 * The outcome panel's actions (MW-1.2): confirmed → «تفاصيل الطلب» then a ghost «بيع جديد»; pending → «بيع جديد»;
 * over the limit → a tinted «بيع جديد», «اطلب رفع حد للزبون» when the store may, and «إلغاء الطلب».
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
    const variants = {
        confirmed: 'ghost',
        pending: 'default',
        over_limit: 'tinted',
    } as const;

    return (
        <div className="flex flex-col gap-2.5 pt-3">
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
                    <Link
                        href={merchant.limitRequests.url({
                            query: { sale_session: sale.public_id },
                        })}
                        className={buttonVariants({
                            size: 'xl',
                            variant: 'ghost',
                        })}
                    >
                        {t('over_limit.limit_increase')}
                    </Link>
                )}
            {kind === 'over_limit' && (
                <Button size="xl" variant="ghost" onClick={onCancel}>
                    {t('cancel_order')}
                </Button>
            )}
        </div>
    );
}
