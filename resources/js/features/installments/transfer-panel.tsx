import { useTranslation } from 'react-i18next';

import { DetailSheet } from '@/components/detail-sheet';
import { SummaryList } from '@/components/summary-list';
import { buttonVariants } from '@/components/ui/button';
import { formatDate, formatNumber } from '@/lib/format';
import merchant from '@/routes/merchant';

import { PanelHeading } from './panel-heading';
import { TransferLines } from './transfer-lines';
import { transferName, transferTones } from './transfer-rows';
import type { TransferDetails, TransfersPayload } from './types';

/**
 * «تفاصيل تحويل» (MW-6.3 Drawer 4176:84317): «تحويل نوفمبر», the state tag, the amount (Heading/2XL) and where and
 * when it arrived; its figures (installments collected, of which after a second attempt, the bank's reference and
 * Tayser Shop's share, invoiced separately); the installments it pays; «تحميل كشف التحويل · Excel» (Tinted, xl).
 */
export function TransferPanel({
    transfer,
    account,
    onClose,
}: {
    transfer: TransferDetails;
    account: TransfersPayload['account'];
    onClose: (publicId: string) => void;
}) {
    const { t, i18n } = useTranslation('installments');
    const number = (value: number) => formatNumber(value, i18n.language);
    const day = formatDate(
        transfer.received_at ?? `${transfer.scheduled_on}T00:00:00`,
        i18n.language,
        { day: 'numeric', month: 'long', year: 'numeric' },
    );

    return (
        <DetailSheet
            title={transferName(t, transfer.scheduled_on, i18n.language)}
            variant="flow"
            open
            onOpenChange={(next) => !next && onClose(transfer.public_id)}
            focusTitle
        >
            <PanelHeading
                tone={transferTones[transfer.status]}
                tag={t(`transfers.state.${transfer.status}`)}
                dirham={transfer.amount}
                meta={t(
                    transfer.received_at === null
                        ? 'transfers.panel.meta_pending'
                        : 'transfers.panel.meta_received',
                    { bank: transfer.bank, last4: account?.last4 ?? '', day },
                )}
            />
            <SummaryList
                entries={[
                    {
                        id: 'collected',
                        label: t('transfers.panel.collected'),
                        value: number(transfer.installment_count),
                    },
                    {
                        id: 'second_attempt',
                        label: t('transfers.panel.second_attempt'),
                        value: number(transfer.second_attempt_count),
                    },
                    {
                        id: 'reference',
                        label: t('transfers.panel.reference'),
                        value: transfer.bank_reference ?? transfer.reference,
                    },
                    {
                        id: 'share',
                        label: t('transfers.panel.share'),
                        value: t('transfers.panel.share_value'),
                    },
                ]}
            />
            <TransferLines transfer={transfer} />
            <div className="pt-3 pb-8.5">
                <a
                    href={merchant.installments.transfers.statement.url(
                        transfer.public_id,
                    )}
                    download
                    className={buttonVariants({
                        variant: 'tinted',
                        size: 'xl',
                        className: 'w-full',
                    })}
                >
                    {t('transfers.panel.statement')}
                </a>
            </div>
        </DetailSheet>
    );
}
