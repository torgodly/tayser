import { DashboardSquare01Icon } from '@hugeicons/core-free-icons';
import { useTranslation } from 'react-i18next';

import { OfflineRetryDialog } from '@/components/offline-retry-dialog';
import { PanelPage } from '@/components/panel-page';
import { formatNumber } from '@/lib/format';
import merchant from '@/routes/merchant';

import { HeaderActions } from './header-actions';
import { monthName } from './installment-text';
import { NoticeTag } from './notice-tag';
import { PageSkeleton } from './page-skeleton';
import { TransferKpis } from './transfer-kpis';
import { TransferPanel } from './transfer-panel';
import { TransferTable } from './transfer-table';
import type { BankTransfersPageProps } from './types';
import { useTransfersUrl } from './use-transfers-url';

/**
 * «تحويلات المصرف» (MW-6.3 4176:81914): the account the bank pays into; «الأقساط» and «تصدير»; a late transfer's
 * notice (4176:82405), the KPIs and the monthly transfers. A transfer opens its details (4176:84317).
 */
export function TransfersScreen({ page }: { page: BankTransfersPageProps }) {
    const { t, i18n } = useTranslation('installments');
    const url = useTransfersUrl();
    const payload = page.page;
    const account = payload?.account ?? null;
    const late = payload?.late ?? null;

    return (
        <PanelPage
            title={t('transfers.title')}
            icon={DashboardSquare01Icon}
            description={
                account === null
                    ? t('transfers.description_no_account')
                    : t('transfers.description', account)
            }
            actions={
                <HeaderActions
                    link={{
                        href: merchant.installments.url(),
                        label: t('actions.installments'),
                    }}
                    exportHref={merchant.installments.transfers.export.url()}
                />
            }
        >
            {payload === undefined ? (
                <PageSkeleton />
            ) : (
                <>
                    {late !== null && (
                        <NoticeTag tone="danger">
                            {t('transfers.late', {
                                month: monthName(
                                    late.scheduled_on,
                                    i18n.language,
                                    {
                                        year: false,
                                    },
                                ),
                                days: t('transfers.days', {
                                    count: late.days,
                                    formatted: formatNumber(
                                        late.days,
                                        i18n.language,
                                    ),
                                }),
                                bank: late.bank,
                            })}
                        </NoticeTag>
                    )}
                    <TransferKpis summary={payload.summary} />
                    <TransferTable
                        payload={payload}
                        onOpen={(row) => url.open(row.id)}
                    />
                </>
            )}
            {page.transfer !== null && (
                <TransferPanel
                    key={page.transfer.public_id}
                    transfer={page.transfer}
                    account={account}
                    onClose={url.close}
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
