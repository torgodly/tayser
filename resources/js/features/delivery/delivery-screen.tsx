import { DashboardSquare01Icon } from '@hugeicons/core-free-icons';
import { useTranslation } from 'react-i18next';

import { OfflineRetryDialog } from '@/components/offline-retry-dialog';
import { PanelPage } from '@/components/panel-page';
import { formatNumber } from '@/lib/format';

import { DeliveryDialogs } from './delivery-dialogs';
import { DeliveryHeaderActions } from './delivery-header-actions';
import { DeliveryKpis } from './delivery-kpis';
import { DeliveryPanel } from './delivery-panel';
import { DeliverySkeleton } from './delivery-skeleton';
import { DeliveryTable } from './delivery-table';
import type { DeliveryPageProps } from './types';
import { useDeliveryFilters } from './use-delivery-filters';
import { useDeliveryFlow } from './use-delivery-flow';
import { useDeliverySteps } from './use-delivery-steps';
import { useDeliveryUrl } from './use-delivery-url';

/**
 * «التسليم» (MW-4.0 4158:66976): the header (the branch, its active drivers, no driver app; «السائقون», «تصدير»), the
 * KPI tabs and the table (three skeleton blocks until the deferred counts arrive, 4234:79389). A row opens its side panel (MW-4.1 – 4.3); steps open over it. A pickup at the branch opens
 * the shell's «سلّم برمز الاستلام» window.
 */
export function DeliveryScreen({
    page,
    codeLength,
    onHandover,
}: {
    page: DeliveryPageProps;
    codeLength: number;
    onHandover: () => void;
}) {
    const { t, i18n } = useTranslation('delivery');
    const url = useDeliveryUrl();
    const flow = useDeliveryFlow();
    const filters = useDeliveryFilters(page);
    const order = page.delivery;
    const onStep = useDeliverySteps({
        openOrder: order?.public_id ?? null,
        flow,
        url,
        onHandover,
    });

    return (
        <PanelPage
            title={t('title')}
            icon={DashboardSquare01Icon}
            description={t('description', {
                branch: page.branch?.name ?? t('all_branches'),
                drivers: t('active_drivers', {
                    count: page.active_drivers,
                    formatted: formatNumber(page.active_drivers, i18n.language),
                }),
            })}
            actions={
                <DeliveryHeaderActions
                    canManageDrivers={page.can.drivers}
                    query={filters.query}
                />
            }
        >
            {page.counts === undefined ? (
                <DeliverySkeleton />
            ) : (
                <>
                    <DeliveryKpis
                        counts={page.counts}
                        tab={page.filters.tab}
                        onTab={url.setTab}
                    />
                    <DeliveryTable page={page} onStep={onStep} />
                </>
            )}
            {order !== null && (
                <DeliveryPanel
                    key={order.public_id}
                    order={order}
                    open={flow.result === null}
                    onClose={() => url.closeOrder(order.public_id)}
                    onStep={(step) =>
                        onStep(step, {
                            public_id: order.public_id,
                            delivery: order.deliveries.at(-1) ?? null,
                        })
                    }
                />
            )}
            <DeliveryDialogs
                page={page}
                flow={flow}
                codeLength={codeLength}
                onDone={url.closeAndRefresh}
            />
            <OfflineRetryDialog
                title={t('offline.title')}
                heading={t('offline.heading')}
                description={t('offline.description')}
                retry={t('offline.retry')}
            />
        </PanelPage>
    );
}
