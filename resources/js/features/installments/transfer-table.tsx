import { BankIcon } from '@hugeicons/core-free-icons';
import { useTranslation } from 'react-i18next';

import { DataTable } from '@/components/data-table';
import { EmptyState } from '@/components/empty-state';
import { ServerPagination } from '@/components/server-pagination';
import { formatNumber } from '@/lib/format';
import merchant from '@/routes/merchant';

import { transferColumns } from './transfer-columns';
import { transferViews, type TransferView } from './transfer-rows';
import type { TransfersPayload } from './types';

/**
 * The MW-6.3 table (4176:81957): the coming month's transfer at the top, then every monthly transfer, newest first,
 * with «4 تحويلات» above and server pagination below. The filter row Figma copies from MW-6.0 has nothing to narrow
 * here (one account, one transfer a month), so the table opens on its count.
 */
export function TransferTable({
    payload,
    onOpen,
}: {
    payload: TransfersPayload;
    onOpen: (row: TransferView) => void;
}) {
    const { t, i18n } = useTranslation('installments');
    const rows = transferViews(payload);
    const { meta } = payload.transfers;

    return (
        <section
            aria-label={t('transfers.table.label')}
            className="overflow-hidden rounded-2xl border border-shell-card-border bg-shell-card"
        >
            <p className="border-b border-border-subtle px-5 py-3.5 text-xs text-muted-foreground">
                {t('transfers.table.count', {
                    count: meta.total,
                    formatted: formatNumber(meta.total, i18n.language),
                })}
            </p>
            <DataTable
                data={rows}
                columns={transferColumns(t, i18n.language, payload, onOpen)}
                getRowId={(row) => row.id}
                getRowLabel={(row) => row.id}
                caption={t('transfers.table.label')}
                fixed
                empty={
                    <EmptyState
                        icon={BankIcon}
                        title={t('transfers.empty.title')}
                        description={t('transfers.empty.description')}
                    />
                }
            />
            {meta.total > 0 && (
                <div className="px-3 py-1">
                    <ServerPagination
                        meta={meta}
                        url={merchant.installments.transfers.url()}
                        query={{}}
                        only={['page']}
                        noun={t('transfers.table.noun')}
                    />
                </div>
            )}
        </section>
    );
}
