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

import {
    saleResultCopy,
    saleResultSummary,
    type SaleResultKind,
} from './sale-result-copy';
import type { SaleDetails } from './types';

export type { SaleResultKind } from './sale-result-copy';

type SaleResultDialogProps = {
    sale: SaleDetails;
    kind: SaleResultKind;
    /** The number the seller typed on this page, shown in full for a number without an account. */
    phone: string | null;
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
 * «انتهت مهلة التأكيد» (4132:41696), «الزبون رفض الطلب» (4132:41423) and «تعذّر الاتصال بالمصرف» (4132:41170). The
 * outcome's heading takes focus when the window opens.
 */
export function SaleResultDialog({
    sale,
    kind,
    phone,
    processing,
    onPrimary,
    onSecondary,
    onClose,
}: SaleResultDialogProps) {
    const { t } = useTranslation('sales');
    const { icon, tone } = looks[kind];
    const copy = saleResultCopy(t, sale, kind, phone);
    const summary = saleResultSummary(t, sale, kind);

    return (
        <ResultDialog
            title={copy.title}
            open
            focusStep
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
