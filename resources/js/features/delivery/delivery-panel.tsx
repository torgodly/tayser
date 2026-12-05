import { PackageIcon } from '@hugeicons/core-free-icons';
import { useTranslation } from 'react-i18next';

import { DetailSheet } from '@/components/detail-sheet';
import { ProductCard } from '@/components/product-card';
import { SummaryList } from '@/components/summary-list';
import { Timeline } from '@/components/timeline';
import { formatMoney } from '@/lib/format';

import { DeliveryPanelActions } from './delivery-panel-actions';
import { DeliveryPanelHeading } from './delivery-panel-heading';
import type { DeliveryStep } from './delivery-row-actions';
import { currentAttempt, stageOf } from './delivery-stage';
import { deliverySummary } from './delivery-summary';
import { deliveryTimeline } from './delivery-timeline';
import type { DeliveryDetails } from './types';

/**
 * The order's delivery panel (MW-4.1 Drawer 4159:61823, 480 at the inline end, p24 gap16): the reference and close,
 * the heading, a Product Card per line, the details box, «مراحل الطلب» and the action bar for where the order is
 * (MW-4.1 waiting for a driver or out with one, MW-4.2 failed, MW-4.3 waiting for the cash).
 */
export function DeliveryPanel({
    order,
    open,
    onClose,
    onStep,
}: {
    order: DeliveryDetails;
    open: boolean;
    onClose: () => void;
    onStep: (step: DeliveryStep) => void;
}) {
    const { t, i18n } = useTranslation('delivery');
    const cash = order.payment_type === 'cash';

    return (
        <DetailSheet
            title={order.reference}
            variant="flow"
            open={open}
            onOpenChange={(next) => !next && onClose()}
            focusTitle
            footerClassName="flex-col items-stretch gap-2.5 border-t-0 pt-3 pb-6"
            actions={
                <DeliveryPanelActions
                    stage={stageOf(order)}
                    attempt={currentAttempt(order)}
                    onStep={onStep}
                />
            }
        >
            <DeliveryPanelHeading order={order} />
            <div className="flex flex-col gap-3">
                {order.items.map((item) => (
                    <ProductCard
                        key={item.public_id}
                        name={item.name}
                        locale={i18n.language}
                        amount={item.line_amount}
                        image={item.image}
                        fallbackIcon={item.is_bundle ? PackageIcon : undefined}
                        meta={[
                            item.category,
                            cash
                                ? t('panel.item.cash')
                                : item.merchant_unit_amount === null
                                  ? null
                                  : t('panel.item.price', {
                                        price: formatMoney(
                                            item.merchant_unit_amount,
                                            i18n.language,
                                        ),
                                    }),
                        ]
                            .filter((part) => part !== null && part !== '')
                            .join(' · ')}
                        tag={t('panel.item.quantity', {
                            quantity: item.quantity,
                            branch: order.branch.name,
                        })}
                    />
                ))}
            </div>
            <SummaryList entries={deliverySummary(t, order, i18n.language)} />
            <section className="flex flex-col">
                <h3 className="pt-4 pb-2 text-lg font-bold text-foreground">
                    {t('panel.timeline')}
                </h3>
                <Timeline events={deliveryTimeline(t, order, i18n.language)} />
            </section>
        </DetailSheet>
    );
}
