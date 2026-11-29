import {
    Alert02Icon,
    CheckmarkCircle02Icon,
    HourglassIcon,
    InformationCircleIcon,
} from '@hugeicons/core-free-icons';
import { Link } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

import { DetailSheet } from '@/components/detail-sheet';
import { ResultPanel } from '@/components/result-panel';
import { SummaryList } from '@/components/summary-list';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button, buttonVariants } from '@/components/ui/button';
import { formatMoney } from '@/lib/format';
import merchant from '@/routes/merchant';

import { customerName, saleSummary } from './sale-summary';
import type { SaleDetails } from './types';

type SaleOutcomeSheetProps = {
    sale: SaleDetails;
    kind: 'confirmed' | 'over_limit' | 'pending';
    onNewSale: () => void;
    onCancel: () => void;
    onClose: () => void;
};

/**
 * The sale's panel after the check or the customer's answer (MW-1.2): «الزبون أكّد» (4113:19691) the order is accepted
 * and handed over with the pickup code; «فوق متاح الزبون» (4113:19198) only the monthly difference, with a limit
 * increase when allowed; «الزبون قيد التفعيل» (4113:19447) nothing is sent until the bank activates the customer.
 */
export function SaleOutcomeSheet({
    sale,
    kind,
    onNewSale,
    onCancel,
    onClose,
}: SaleOutcomeSheetProps) {
    const { t, i18n } = useTranslation('sales');
    const name = customerName(t, sale);
    const difference = sale.check?.difference_amount ?? null;

    return (
        <DetailSheet
            title={t(`${kind}.title`)}
            open
            onOpenChange={(open) => !open && onClose()}
        >
            {kind === 'over_limit' && (
                <Alert tone="warning" icon={InformationCircleIcon}>
                    <AlertDescription className="text-xs text-warning-subtle-foreground">
                        {difference === null
                            ? t('over_limit.alert_plain')
                            : t('over_limit.alert', {
                                  difference: formatMoney(
                                      difference,
                                      i18n.language,
                                  ),
                              })}
                    </AlertDescription>
                </Alert>
            )}
            <ResultPanel
                icon={
                    kind === 'confirmed'
                        ? CheckmarkCircle02Icon
                        : kind === 'pending'
                          ? HourglassIcon
                          : Alert02Icon
                }
                tone={kind === 'confirmed' ? 'success' : 'warning'}
                title={
                    kind === 'pending'
                        ? undefined
                        : t(`${kind}.heading`, { name })
                }
                description={t(`${kind}.description`)}
                className="pt-10"
            />
            {kind === 'confirmed' ? (
                <Alert tone="warning">
                    <AlertTitle>{t('confirmed.alert_title')}</AlertTitle>
                    <AlertDescription>
                        {t('confirmed.alert_description')}
                    </AlertDescription>
                </Alert>
            ) : (
                <SummaryList
                    entries={
                        kind === 'pending'
                            ? [
                                  ...saleSummary(t, sale, ['customer']),
                                  {
                                      id: 'activation',
                                      label: t('rows.activation'),
                                      value: t('pending.activation'),
                                  },
                                  {
                                      id: 'cart',
                                      label: t('rows.cart'),
                                      value: t('pending.cart_saved', {
                                          reference: sale.reference,
                                      }),
                                      emphasis: true,
                                  },
                              ]
                            : saleSummary(t, sale)
                    }
                />
            )}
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
                <Button
                    size="xl"
                    variant={
                        kind === 'over_limit'
                            ? 'tinted'
                            : kind === 'pending'
                              ? 'default'
                              : 'ghost'
                    }
                    onClick={onNewSale}
                >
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
        </DetailSheet>
    );
}
