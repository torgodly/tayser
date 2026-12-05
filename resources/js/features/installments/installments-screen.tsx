import { DashboardSquare01Icon } from '@hugeicons/core-free-icons';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';

import { OfflineRetryDialog } from '@/components/offline-retry-dialog';
import { PanelPage } from '@/components/panel-page';
import merchant from '@/routes/merchant';

import { HeaderActions } from './header-actions';
import type { InstallmentStep } from './installment-columns';
import {
    InstallmentDialogs,
    type InstallmentDialog,
} from './installment-dialogs';
import { InstallmentKpis } from './installment-kpis';
import { InstallmentNotices } from './installment-notices';
import { InstallmentTable } from './installment-table';
import { dayMonth, monthName } from './installment-text';
import { PageSkeleton } from './page-skeleton';
import { PlanPanel } from './plan-panel';
import type { InstallmentRow, InstallmentsPageProps } from './types';
import { useInstallmentsFilters } from './use-installments-filters';
import { useInstallmentsUrl } from './use-installments-url';

/**
 * «الأقساط» (MW-6.0 4176:79935): the collection month and the bank's transfer day; «تحويلات المصرف» and «تصدير»;
 * the bank's notices, the KPI tabs and the month's installments (three skeleton blocks while they load, 4234:91799).
 * A row opens the customer's plan (MW-6.2); a failed deduction or the bank's wait opens its window (MW-6.4).
 */
export function InstallmentsScreen({ page }: { page: InstallmentsPageProps }) {
    const { t, i18n } = useTranslation('installments');
    const url = useInstallmentsUrl();
    const { exportQuery } = useInstallmentsFilters(page);
    const [dialog, setDialog] = useState<InstallmentDialog | null>(null);
    const payload = page.installments;
    const month = monthName(page.month.value, i18n.language);
    const transferOn = page.month.transfer_on;
    const onStep = (step: InstallmentStep, row: InstallmentRow) =>
        step === 'plan'
            ? url.openPlan(row.public_id)
            : setDialog(step === 'failure' ? { step, row } : { step });

    return (
        <PanelPage
            title={t('title')}
            icon={DashboardSquare01Icon}
            description={
                transferOn === null
                    ? t('description_no_transfer', { month })
                    : t('description', {
                          month,
                          day: dayMonth(transferOn, i18n.language),
                      })
            }
            actions={
                <HeaderActions
                    link={
                        page.can.transfers
                            ? {
                                  href: merchant.installments.transfers.url(),
                                  label: t('actions.transfers'),
                              }
                            : null
                    }
                    exportHref={merchant.installments.export.url({
                        query: exportQuery,
                    })}
                />
            }
        >
            {payload === undefined ? (
                <PageSkeleton />
            ) : (
                <>
                    <InstallmentNotices
                        status={payload.status}
                        onAwaiting={() => setDialog({ step: 'awaiting' })}
                    />
                    <InstallmentKpis
                        summary={payload.summary}
                        tab={page.filters.tab}
                        onTab={url.setTab}
                    />
                    <InstallmentTable
                        page={page}
                        payload={payload}
                        onStep={onStep}
                    />
                    <InstallmentDialogs
                        dialog={dialog}
                        awaiting={payload.status.awaiting}
                        onClose={() => setDialog(null)}
                        onPlan={(row) => {
                            setDialog(null);
                            url.openPlan(row.public_id);
                        }}
                    />
                </>
            )}
            {page.plan !== null && (
                <PlanPanel
                    key={page.plan.focus}
                    plan={page.plan}
                    onClose={url.closePlan}
                />
            )}
            <OfflineRetryDialog
                title={t('offline.title')}
                heading={t('offline.heading')}
                description={t('offline.description')}
                retry={t('offline.retry')}
            />
        </PanelPage>
    );
}
