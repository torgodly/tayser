import {
    BankIcon,
    CancelCircleIcon,
    TimeQuarterPassIcon,
    UserAdd01Icon,
} from '@hugeicons/core-free-icons';
import { useTranslation } from 'react-i18next';

import { ResultDialog } from '@/components/result-dialog';
import { ResultPanel } from '@/components/result-panel';
import { SummaryList } from '@/components/summary-list';
import { Button } from '@/components/ui/button';

import { customerName, saleSummary } from './sale-summary';
import type { SaleDetails } from './types';

export type SaleResultKind =
    | 'not_registered'
    | 'refused'
    | 'expired'
    | 'rejected'
    | 'bank';

type SaleResultDialogProps = {
    sale: SaleDetails;
    kind: SaleResultKind;
    processing: boolean;
    /** The primary step: resend the sign-up link, another number, send again, edit the cart, retry the check. */
    onPrimary: () => void;
    onSecondary: () => void;
    onClose: () => void;
};

const looks = {
    not_registered: { icon: UserAdd01Icon, tone: 'info' },
    refused: { icon: CancelCircleIcon, tone: 'danger' },
    expired: { icon: TimeQuarterPassIcon, tone: 'warning' },
    rejected: { icon: CancelCircleIcon, tone: 'danger' },
    bank: { icon: BankIcon, tone: 'warning' },
} as const;

/**
 * The sale's outcome windows (MW-1.2): «الزبون غير مسجّل» (4132:40167), a customer the bank refused or blocked,
 * «انتهت مهلة التأكيد» (4132:41696), «الزبون رفض الطلب» (4132:41423) and «تعذّر الاتصال بالمصرف» (4132:41170).
 */
export function SaleResultDialog({
    sale,
    kind,
    processing,
    onPrimary,
    onSecondary,
    onClose,
}: SaleResultDialogProps) {
    const { t } = useTranslation('sales');
    const name = customerName(t, sale);
    const { icon, tone } = looks[kind];
    const copy = {
        not_registered: {
            title: t('not_registered.title'),
            heading: t('not_registered.heading'),
            description: t('not_registered.description', {
                phone: sale.customer?.phone ?? '',
            }),
            primary: t('not_registered.resend'),
            secondary: t('not_registered.other_number'),
        },
        refused: {
            title: t('refused.title'),
            heading: undefined,
            description: t(
                sale.outcome === 'customer_rejected'
                    ? 'refused.customer_rejected'
                    : 'refused.customer_blocked',
            ),
            primary: t('not_registered.other_number'),
            secondary: t('new_sale'),
        },
        expired: {
            title: t('expired.title'),
            heading: t('expired.heading'),
            description: t('expired.description', { name }),
            primary: t('expired.resend'),
            secondary: t('new_sale'),
        },
        rejected: {
            title: t('rejected.title'),
            heading: t('rejected.heading', { name }),
            description: t('rejected.description'),
            primary: t('rejected.edit_cart'),
            secondary: t('new_sale'),
        },
        bank: {
            title: t('bank.title'),
            heading: t('bank.heading'),
            description: t('bank.description'),
            primary: t('bank.retry'),
            secondary: t('bank.back'),
        },
    }[kind];
    const summary =
        kind === 'expired'
            ? saleSummary(t, sale, ['order', 'amount'])
            : kind === 'rejected'
              ? [
                    ...saleSummary(t, sale, ['order', 'amount']),
                    {
                        id: 'status',
                        label: t('rows.status'),
                        value: t('rejected.status'),
                        emphasis: true,
                    },
                ]
              : null;

    return (
        <ResultDialog
            title={copy.title}
            open
            onOpenChange={(open) => !open && onClose()}
            actions={
                <>
                    <Button size="xl" onClick={onPrimary} loading={processing}>
                        {copy.primary}
                    </Button>
                    <Button size="xl" variant="ghost" onClick={onSecondary}>
                        {copy.secondary}
                    </Button>
                </>
            }
        >
            <ResultPanel
                icon={icon}
                tone={tone}
                title={copy.heading}
                description={copy.description}
            />
            {summary !== null && <SummaryList entries={summary} />}
        </ResultDialog>
    );
}
