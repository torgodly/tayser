import { useTranslation } from 'react-i18next';

import { formatNumber, formatRelativeDateTime } from '@/lib/format';

import { NoticeTag } from './notice-tag';
import type { InstallmentsPayload } from './types';

/**
 * The month's notices above the KPIs: the bank's data could not be refreshed (4176:81415, Warning: when it was last
 * updated, and that it retries), and installments a manual-file bank has not recorded yet (Info; opens «بانتظار
 * المصرف», MW-6.4 4176:85469).
 */
export function InstallmentNotices({
    status,
    onAwaiting,
}: {
    status: InstallmentsPayload['status'];
    onAwaiting: () => void;
}) {
    const { t, i18n } = useTranslation('installments');
    const waiting = status.awaiting.reduce((sum, bank) => sum + bank.count, 0);
    const first = status.awaiting[0];

    if (status.stale === null && first === undefined) {
        return null;
    }

    return (
        <div className="flex flex-col gap-2">
            {status.stale !== null && (
                <NoticeTag tone="warning">
                    {status.stale.last_updated_at === null
                        ? t('notice.stale_unknown')
                        : t('notice.stale', {
                              time: formatRelativeDateTime(
                                  status.stale.last_updated_at,
                                  i18n.language,
                              ),
                          })}
                </NoticeTag>
            )}
            {first !== undefined && (
                <NoticeTag tone="info" onSelect={onAwaiting}>
                    {t('notice.awaiting', {
                        count: waiting,
                        formatted: formatNumber(waiting, i18n.language),
                        bank: first.bank,
                    })}
                </NoticeTag>
            )}
        </div>
    );
}
