import { useTranslation } from 'react-i18next';

import { formatNumber } from '@/lib/format';

import { LineCell, LineGroup } from './line-cell';
import type { TransferDetails } from './types';

/** «الأقساط · 104» (4176:84340): the installments the transfer pays, then how many of them the panel shows. */
export function TransferLines({ transfer }: { transfer: TransferDetails }) {
    const { t, i18n } = useTranslation('installments');
    const number = (value: number) => formatNumber(value, i18n.language);

    return (
        <>
            <LineGroup
                title={t('transfers.panel.installments', {
                    count: number(transfer.installments_total),
                })}
            >
                {transfer.installments.map((line) => (
                    <LineCell
                        key={line.public_id}
                        title={t('transfers.panel.line_title', {
                            customer: line.customer,
                            reference: line.order_reference,
                        })}
                        sub={t('transfers.panel.line_sub', {
                            sequence: number(line.sequence),
                            of: number(line.of),
                        })}
                        dirham={line.amount}
                    />
                ))}
            </LineGroup>
            {transfer.installments_total > transfer.installments.length && (
                <p className="text-xs text-muted-foreground">
                    {t('transfers.panel.more', {
                        shown: number(transfer.installments.length),
                        total: number(transfer.installments_total),
                    })}
                </p>
            )}
        </>
    );
}
