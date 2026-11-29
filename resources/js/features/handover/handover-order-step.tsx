import { CheckmarkCircle02Icon } from '@hugeicons/core-free-icons';
import { Link } from '@inertiajs/react';
import { useId, useState } from 'react';
import { useTranslation } from 'react-i18next';

import { ResultPanel } from '@/components/result-panel';
import { SummaryList } from '@/components/summary-list';
import { Button, buttonVariants } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Field, FieldLabel } from '@/components/ui/field';
import { formatMoney } from '@/lib/format';
import merchant from '@/routes/merchant';

import type { HandoverOrder } from './use-handover';

type HandoverOrderStepProps = {
    order: HandoverOrder;
    done: boolean;
    processing: boolean;
    onComplete: () => void;
    onClose: () => void;
};

/**
 * «الرمز صحيح» (4113:20116) and «تم التسليم» (4132:43253): the order and product to check, then the confirmation.
 * A cash order asks the seller to confirm they took the amount before «إتمام التسليم».
 */
export function HandoverOrderStep({
    order,
    done,
    processing,
    onComplete,
    onClose,
}: HandoverOrderStepProps) {
    const { t, i18n } = useTranslation('handover');
    const cashId = useId();
    const [cashReceived, setCashReceived] = useState(false);
    const cash = order.cash_to_collect_amount;
    const product = order.items.map((item) => item.name).join('، ');
    const prefix = done ? 'done' : 'preview';

    return (
        <>
            <ResultPanel
                icon={CheckmarkCircle02Icon}
                tone="success"
                title={done ? undefined : t('preview.title')}
                description={t(
                    cash === null
                        ? `${prefix}.description`
                        : `${prefix}.cash_description`,
                    { customer: order.customer.name },
                )}
            />
            <SummaryList
                entries={[
                    {
                        id: 'order',
                        label: t('rows.order'),
                        value: <bdi>{order.reference}</bdi>,
                    },
                    {
                        id: 'product',
                        label: t('rows.product'),
                        value: <bdi>{product}</bdi>,
                    },
                    cash === null
                        ? {
                              id: 'payment',
                              label: t('rows.payment'),
                              value: t('payment.installment', {
                                  months: order.plan_months ?? 0,
                              }),
                              emphasis: done,
                          }
                        : {
                              id: 'cash',
                              label: t('rows.cash'),
                              value: formatMoney(cash, i18n.language),
                              emphasis: true,
                          },
                    ...(done
                        ? []
                        : [
                              {
                                  id: 'status',
                                  label: t('rows.status'),
                                  value: order.status_label,
                                  emphasis: true,
                              },
                          ]),
                ]}
            />
            {!done && cash !== null && (
                <Field orientation="horizontal">
                    <Checkbox
                        id={cashId}
                        checked={cashReceived}
                        onCheckedChange={(checked) =>
                            setCashReceived(checked === true)
                        }
                    />
                    <FieldLabel htmlFor={cashId}>
                        {t('preview.cash_received', {
                            amount: formatMoney(cash, i18n.language),
                        })}
                    </FieldLabel>
                </Field>
            )}
            <div className="flex flex-col gap-2.5 pt-3 pb-8.5">
                {done ? (
                    <>
                        <Button size="xl" onClick={onClose}>
                            {t('done.ok')}
                        </Button>
                        <Link
                            href={merchant.orders.url({
                                query: { order: order.public_id },
                            })}
                            className={buttonVariants({
                                variant: 'ghost',
                                size: 'xl',
                            })}
                        >
                            {t('done.details')}
                        </Link>
                    </>
                ) : (
                    <Button
                        size="xl"
                        onClick={onComplete}
                        loading={processing}
                        disabled={cash !== null && !cashReceived}
                    >
                        {t('preview.complete')}
                    </Button>
                )}
            </div>
        </>
    );
}
