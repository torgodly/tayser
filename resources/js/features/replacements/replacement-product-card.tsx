import { PackageIcon } from '@hugeicons/core-free-icons';
import { useTranslation } from 'react-i18next';

import { Icon } from '@/components/ui/icon';
import { formatDate, formatMoney } from '@/lib/format';

import type { ReplacementDetails } from './types';

/**
 * The product the customer received (MW-5.1 Product Card): the name, «لابتوبات · TS-10477», the line's amount and the
 * «استلمته 19 نوفمبر · فرع قرجي» pill (or «· توصيل»), with the photo (or the package glyph) at the inline end.
 */
export function ReplacementProductCard({
    request,
}: {
    request: ReplacementDetails;
}) {
    const { t, i18n } = useTranslation('replacements');
    const female = request.customer.gender === 'female';

    return (
        <article className="flex items-center gap-3 rounded-xl border border-border bg-surface px-3 py-2.5">
            <div className="flex min-w-0 flex-1 flex-col items-start gap-1">
                <h3 className="text-sm font-medium text-foreground">
                    {request.product.name}
                </h3>
                <p className="text-xs text-muted-foreground">
                    {t('panel.card.meta', {
                        category: request.category,
                        order: request.order.reference,
                    })}
                </p>
                <bdi className="text-base font-medium text-foreground tabular-nums">
                    {formatMoney(request.line_amount, i18n.language)}
                </bdi>
                <span className="rounded-full bg-brand-subtle px-2 py-0.5 text-xs font-bold text-brand-subtle-foreground">
                    {t(`panel.card.received_${female ? 'female' : 'male'}`, {
                        date: formatDate(request.delivered_at, i18n.language, {
                            day: 'numeric',
                            month: 'long',
                        }),
                        place:
                            request.order.fulfilment === 'delivery'
                                ? t('panel.card.delivery')
                                : request.branch.name,
                    })}
                </span>
            </div>
            <span className="flex size-24 shrink-0 items-center justify-center overflow-hidden rounded-lg bg-surface">
                {request.product.image === null ? (
                    <Icon
                        icon={PackageIcon}
                        size="lg"
                        className="text-icon-secondary"
                    />
                ) : (
                    <img
                        src={request.product.image}
                        alt=""
                        className="size-full object-contain"
                    />
                )}
            </span>
        </article>
    );
}
