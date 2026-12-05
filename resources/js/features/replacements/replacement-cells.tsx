import { useTranslation } from 'react-i18next';

import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import { Badge, BadgeDot } from '@/components/ui/badge';
import { useNow } from '@/hooks/use-now';
import { cn } from '@/lib/utils';

import { problemHint, statusTones } from './replacement-status';
import type { ReplacementRow } from './types';

/**
 * «الطلب» (MW-5.0): the request's reference (a button that opens the panel) over the product and the original order,
 * «لابتوب Lenovo IdeaPad 3 · TS-10477».
 */
export function RequestCell({
    request,
    onOpen,
}: {
    request: ReplacementRow;
    onOpen: () => void;
}) {
    const { t } = useTranslation('replacements');

    return (
        <span className="flex flex-col items-start gap-0.5">
            <button
                type="button"
                onClick={onOpen}
                data-request-trigger={request.public_id}
                aria-label={t('table.open', { reference: request.reference })}
                className="inline-flex min-h-6 items-center rounded-xs font-medium text-foreground outline-none hover:underline focus-visible:shadow-focus"
            >
                <bdi>{request.reference}</bdi>
            </button>
            <span className="text-xs text-muted-foreground">
                {t('table.product_line', {
                    product: request.product.name,
                    order: request.order.reference,
                })}
            </span>
        </span>
    );
}

/** «الزبون»: the 32 px avatar with the first letter, the abbreviated name over the masked phone. */
export function CustomerCell({
    customer,
}: {
    customer: ReplacementRow['customer'];
}) {
    return (
        <span className="flex items-center gap-2.5">
            <Avatar size="sm">
                <AvatarFallback>{customer.name.slice(0, 1)}</AvatarFallback>
            </Avatar>
            <span className="flex flex-col items-start gap-0.5">
                <span className="font-medium">{customer.name}</span>
                <bdi dir="ltr" className="text-xs text-muted-foreground">
                    {customer.phone}
                </bdi>
            </span>
        </span>
    );
}

const hintTones = {
    muted: 'text-muted-foreground',
    warning: 'text-warning-subtle-foreground',
    danger: 'text-destructive-subtle-foreground',
} as const;

/**
 * «المشكلة»: the defect in the customer's words over what is due (live on the shared minute clock); a rejection shows
 * the store's note over its short reason in Danger («كسر بسبب سقوط» / «لا عيب صناعة»).
 */
export function ProblemCell({ request }: { request: ReplacementRow }) {
    const { t, i18n } = useTranslation('replacements');
    const now = useNow();
    const hint = problemHint(t, request, now, i18n.language);
    const rejected =
        request.status === 'rejected' || request.status === 'disputed';
    const title =
        rejected && request.rejection_note !== null
            ? request.rejection_note
            : request.defect_summary;

    return (
        <span className="flex flex-col items-start gap-0.5">
            <span className="font-medium text-foreground">{title}</span>
            <span className={cn('text-xs', hintTones[hint.tone])}>
                {hint.text}
            </span>
        </span>
    );
}

/** «الحالة»: a dotted badge, «جديد» Warning, «قيد الفحص» Info, «تم الاستبدال» Success, «مرفوض» Danger. */
export function ReplacementStatusBadge({
    status,
}: {
    status: ReplacementRow['status'];
}) {
    const { t } = useTranslation('replacements');

    return (
        <Badge tone={statusTones[status]}>
            <BadgeDot />
            {t(`status.${status}`)}
        </Badge>
    );
}
