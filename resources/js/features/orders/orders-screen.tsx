import { DashboardSquare01Icon } from '@hugeicons/core-free-icons';
import { useTranslation } from 'react-i18next';

import { OfflineRetryDialog } from '@/components/offline-retry-dialog';
import { PanelPage } from '@/components/panel-page';

import type { OrderRowAction } from './order-columns';
import { OrderDialogs } from './order-dialogs';
import { OrderKpis } from './order-kpis';
import { closedKind } from './order-outcomes';
import { OrderPanel } from './order-panel';
import { OrdersHeaderActions } from './orders-header-actions';
import { OrdersNotices } from './orders-notices';
import { OrdersTable } from './orders-table';
import type { OrderRow, OrdersPageProps } from './types';
import { useOrderFilters } from './use-order-filters';
import { useOrderFlow } from './use-order-flow';
import { useOrdersPolling } from './use-orders-polling';
import { useOrdersUrl } from './use-orders-url';

/**
 * «الطلبات» (MW-3.0 4147:60894): the header (the branch and how it accepts orders; «إعدادات القبول», «تصدير»), the
 * deadline and auto-acceptance tags, the KPI tabs and the table. A row opens its side panel (MW-3.1), or for an order
 * on hold or closed its window (MW-3.4); decisions open over it (MW-3.2, MW-3.3). The ready order's «تسليم برمز
 * الاستلام» opens the shell's handover window. The list, counts and sidebar refresh in the background.
 */
export function OrdersScreen({
    page,
    onHandover,
}: {
    page: OrdersPageProps;
    onHandover: () => void;
}) {
    const { t } = useTranslation('orders');
    const url = useOrdersUrl();
    const flow = useOrderFlow();
    const filters = useOrderFilters(page);
    const order = page.order;
    useOrdersPolling(flow.step !== null || flow.result !== null);
    const panelOpen =
        order !== null &&
        flow.result === null &&
        order.status !== 'on_hold' &&
        closedKind(order) === null;
    const onAction = (action: OrderRowAction, row: OrderRow) => {
        if (action === 'transfer') {
            flow.setStep({ name: 'transfer', row });

            return;
        }

        if (action !== 'open') {
            flow.setStep({
                name: action === 'reject' ? 'reasons' : action,
                order: row.public_id,
            });
        }

        url.openOrder(row.public_id);
    };
    return (
        <PanelPage
            title={t('title')}
            icon={DashboardSquare01Icon}
            description={
                page.branch === null
                    ? t('description.all')
                    : t(`description.${page.branch.acceptance_mode}`, {
                          branch: page.branch.name,
                          hours: page.branch.response_hours,
                      })
            }
            actions={
                <OrdersHeaderActions
                    canConfigure={page.can.acceptance_settings}
                    query={filters.query}
                />
            }
        >
            <OrdersNotices
                branch={page.branch}
                dueSoon={page.counts?.due_soon ?? 0}
            />
            <OrderKpis
                counts={page.counts}
                tab={page.filters.status}
                onTab={url.setTab}
            />
            <OrdersTable page={page} onAction={onAction} />
            {order !== null && (
                <OrderPanel
                    key={order.public_id}
                    order={order}
                    open={panelOpen}
                    can={page.can}
                    onClose={() => url.closeOrder(order.public_id)}
                    onStep={(step) =>
                        step === 'handover'
                            ? onHandover()
                            : flow.setStep({
                                  name: step,
                                  order: order.public_id,
                              })
                    }
                />
            )}
            <OrderDialogs
                page={page}
                flow={flow}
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
