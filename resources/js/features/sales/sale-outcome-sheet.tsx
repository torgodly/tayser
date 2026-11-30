import {
    CheckmarkCircle02Icon,
    HourglassIcon,
    InformationCircleIcon,
} from '@hugeicons/core-free-icons';
import { useTranslation } from 'react-i18next';

import { DetailSheet } from '@/components/detail-sheet';
import { ResultPanel } from '@/components/result-panel';
import { SummaryList } from '@/components/summary-list';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { formatMoney } from '@/lib/format';

import { SaleOutcomeActions } from './sale-outcome-actions';
import { customerName, pendingSummary, saleSummary } from './sale-summary';
import type { SaleDetails } from './types';

export type SaleOutcomeKind = 'confirmed' | 'over_limit' | 'pending';

type SaleOutcomeSheetProps = {
    sale: SaleDetails;
    kind: SaleOutcomeKind;
    onNewSale: () => void;
    onCancel: () => void;
    onClose: () => void;
};

const icons = {
    confirmed: CheckmarkCircle02Icon,
    pending: HourglassIcon,
    over_limit: HourglassIcon,
} as const;

const tones = {
    confirmed: 'success',
    pending: 'warning',
    over_limit: 'info',
} as const;

/**
 * The sale's panel after the check or the customer's answer (MW-1.2): «الزبون أكّد» (4113:19691) the order is accepted
 * and handed over with the pickup code; «فوق متاح الزبون» (4113:19198) only the monthly difference (checked again on
 * every visit), the hourglass in info, and a limit increase when allowed; «الزبون قيد التفعيل» (4113:19447) the cart is saved for the named customer and sent to them as
 * soon as the bank activates them. Focus lands on the outcome's heading.
 */
export function SaleOutcomeSheet({
    sale,
    kind,
    onNewSale,
    onCancel,
    onClose,
}: SaleOutcomeSheetProps) {
    const { t, i18n } = useTranslation('sales');
    const name = customerName(t, sale);
    const difference = sale.check?.difference_amount ?? null;

    return (
        <DetailSheet
            variant="flow"
            focusTitle
            title={t(`${kind}.title`)}
            open
            onOpenChange={(open) => !open && onClose()}
        >
            {kind === 'over_limit' && (
                <Alert
                    tone="warning"
                    icon={InformationCircleIcon}
                    role={undefined}
                >
                    <AlertDescription className="text-xs text-warning-subtle-foreground">
                        {t('over_limit.alert', {
                            difference: formatMoney(
                                difference ?? 0,
                                i18n.language,
                            ),
                        })}
                    </AlertDescription>
                </Alert>
            )}
            <ResultPanel
                icon={icons[kind]}
                tone={tones[kind]}
                title={
                    kind === 'pending'
                        ? undefined
                        : t(`${kind}.heading`, {
                              name: sale.customer?.first_name ?? name,
                              context: sale.customer?.gender ?? undefined,
                          })
                }
                description={t(`${kind}.description`, {
                    name,
                    context: sale.customer?.gender ?? undefined,
                })}
                className="pt-10"
            />
            {kind === 'confirmed' ? (
                <Alert tone="warning" role={undefined}>
                    <AlertTitle>{t('confirmed.alert_title')}</AlertTitle>
                    <AlertDescription>
                        {t('confirmed.alert_description')}
                    </AlertDescription>
                </Alert>
            ) : (
                <SummaryList
                    entries={
                        kind === 'pending'
                            ? pendingSummary(t, sale, i18n.language)
                            : saleSummary(t, sale)
                    }
                />
            )}
            <SaleOutcomeActions
                sale={sale}
                kind={kind}
                onNewSale={onNewSale}
                onCancel={onCancel}
            />
        </DetailSheet>
    );
}
