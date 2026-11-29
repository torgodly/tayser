import { CheckmarkCircle02Icon } from '@hugeicons/core-free-icons';
import { useTranslation } from 'react-i18next';

import { ResultDialog } from '@/components/result-dialog';
import { ResultPanel } from '@/components/result-panel';
import { SummaryList } from '@/components/summary-list';
import { Button } from '@/components/ui/button';
import { useSecondsUntil } from '@/hooks/use-seconds-until';

import { timeLeft } from './order-deadline';

/**
 * «تم تحويل الطلب» (MW-3.4 4148:61219): the order went to the other branch, whose manager and the customer were told;
 * the branch prepares and hands it over, and the deadline stays as it was (live, in Text/Brand).
 */
export function TransferredDialog({
    result,
    onClose,
}: {
    result: { reference: string; branch: string; respond_by: string };
    onClose: () => void;
}) {
    const { t } = useTranslation('orders');
    const seconds = useSecondsUntil(result.respond_by);

    return (
        <ResultDialog
            title={t('transfer.title')}
            open
            focusStep
            onOpenChange={(open) => !open && onClose()}
        >
            <ResultPanel
                icon={CheckmarkCircle02Icon}
                tone="success"
                title={t('transfer.done_heading', { branch: result.branch })}
                description={t('transfer.done_description', {
                    branch: result.branch,
                })}
            />
            <SummaryList
                entries={[
                    {
                        id: 'order',
                        label: t('results.order'),
                        value: <bdi>{result.reference}</bdi>,
                    },
                    {
                        id: 'branch',
                        label: t('transfer.new_branch'),
                        value: result.branch,
                    },
                    {
                        id: 'deadline',
                        label: t('transfer.deadline'),
                        value: timeLeft(t, seconds),
                        emphasis: true,
                    },
                ]}
            />
            <div className="flex flex-col gap-2.5 pt-3 pb-8.5">
                <Button size="xl" onClick={onClose}>
                    {t('results.back_to_orders')}
                </Button>
            </div>
        </ResultDialog>
    );
}
