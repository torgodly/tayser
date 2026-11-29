import {
    CheckmarkCircle02Icon,
    HourglassIcon,
} from '@hugeicons/core-free-icons';
import { useTranslation } from 'react-i18next';

import { DetailSheet } from '@/components/detail-sheet';
import { ResultPanel } from '@/components/result-panel';
import { SummaryList } from '@/components/summary-list';
import { Alert, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { useSecondsUntil } from '@/hooks/use-seconds-until';
import { formatMoney, formatNumber } from '@/lib/format';

import { customerName, saleSummary } from './sale-summary';
import type { SaleDetails } from './types';

type SaleWaitingSheetProps = {
    sale: SaleDetails;
    onNewSale: () => void;
    onCancel: () => void;
    onClose: () => void;
};

/**
 * «بانتظار تأكيد الزبون» (MW-1.2 4113:18949): within the limit, the cart is in the customer's app; they pick the
 * plan and confirm with a code within 30 minutes (the countdown). The page polls and moves on when they answer.
 */
export function SaleWaitingSheet({
    sale,
    onNewSale,
    onCancel,
    onClose,
}: SaleWaitingSheetProps) {
    const { t, i18n } = useTranslation('sales');
    const seconds = useSecondsUntil(sale.confirm_by);
    const time = `${formatNumber(Math.floor(seconds / 60), i18n.language)}:${formatNumber(seconds % 60, i18n.language, { minimumIntegerDigits: 2 })}`;
    const monthly = sale.check?.monthly_amount ?? null;

    return (
        <DetailSheet
            variant="flow"
            focusTitle
            title={t('waiting.title')}
            open
            onOpenChange={(open) => !open && onClose()}
        >
            {monthly !== null && (
                <Alert
                    tone="success"
                    layout="inline"
                    icon={CheckmarkCircle02Icon}
                    role={undefined}
                    className="border-0 px-3 py-2.5"
                >
                    <AlertTitle className="text-xs font-medium text-success-subtle-foreground">
                        {t('waiting.within_limit', {
                            monthly: formatMoney(monthly, i18n.language),
                        })}
                    </AlertTitle>
                </Alert>
            )}
            <ResultPanel
                icon={HourglassIcon}
                tone="info"
                title={t('waiting.heading', {
                    name: sale.customer?.first_name ?? customerName(t, sale),
                })}
                description={t('waiting.description')}
                className="pt-24"
            />
            <p
                role="timer"
                aria-live="off"
                className="text-center text-sm font-medium text-foreground tabular-nums"
            >
                {seconds > 0
                    ? t('waiting.countdown', { time })
                    : t('waiting.countdown_done')}
            </p>
            <SummaryList entries={saleSummary(t, sale)} />
            <div className="flex flex-col gap-2.5 pt-3">
                <Button size="xl" variant="tinted" onClick={onNewSale}>
                    {t('new_sale')}
                </Button>
                <Button size="xl" variant="ghost" onClick={onCancel}>
                    {t('cancel_order')}
                </Button>
            </div>
        </DetailSheet>
    );
}
