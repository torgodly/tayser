import { useTranslation } from 'react-i18next';

import { Badge, BadgeDot } from '@/components/ui/badge';
import { formatNumber } from '@/lib/format';

import {
    detailLines,
    installmentState,
    stateTones,
    type InstallmentState,
} from './installment-state';
import type { InstallmentRow } from './types';

/** «الطلب والقسط» (4176:80002): the order number (a button that opens the plan) over the product and «1 من 12». */
export function InstallmentOrderCell({
    row,
    onOpen,
}: {
    row: InstallmentRow;
    onOpen: () => void;
}) {
    const { t, i18n } = useTranslation('installments');
    const values = {
        product: row.product,
        sequence: formatNumber(row.sequence, i18n.language),
        of: formatNumber(row.of, i18n.language),
    };

    return (
        <span className="flex flex-col items-start gap-0.5">
            <button
                type="button"
                onClick={onOpen}
                data-installment-trigger={row.public_id}
                aria-label={t('table.open', { reference: row.order_reference })}
                className="rounded-xs font-medium text-foreground outline-none hover:underline focus-visible:shadow-focus"
            >
                <bdi>{row.order_reference}</bdi>
            </button>
            <span className="text-xs text-muted-foreground">
                {t(
                    row.product === null
                        ? 'table.sequence_only'
                        : 'table.sequence',
                    values,
                )}
            </span>
        </span>
    );
}

/** «التفاصيل» (4176:80005): the day that matters over what it means («26 نوفمبر / محاولة ثانية»). */
export function InstallmentDetailCell({ row }: { row: InstallmentRow }) {
    const { t, i18n } = useTranslation('installments');
    const [first, second] = detailLines(
        t,
        row,
        installmentState(row, row.salary_moved),
        i18n.language,
    );

    return (
        <span className="flex flex-col items-start gap-0.5">
            <span className="font-medium text-foreground">{first}</span>
            {second !== null && (
                <span className="text-xs text-muted-foreground">{second}</span>
            )}
        </span>
    );
}

/** «الحالة» (4176:80006): the state as a dotted badge. */
export function InstallmentStateBadge({ state }: { state: InstallmentState }) {
    const { t } = useTranslation('installments');

    return (
        <Badge tone={stateTones[state]}>
            <BadgeDot />
            {t(`state.${state}`)}
        </Badge>
    );
}
