import { CheckmarkCircle02Icon, PackageIcon } from '@hugeicons/core-free-icons';
import type { TFunction } from 'i18next';
import { useTranslation } from 'react-i18next';

import type { SummaryEntry } from '@/components/summary-list';
import { Button } from '@/components/ui/button';

import { ReplacementNotice } from './replacement-notice';
import { planValue, productNoun } from './replacement-summary';
import type { ReplacementDetails, ReplacementResult } from './types';

type Kind = Exclude<ReplacementResult['kind'], 'arrived' | 'evidence'>;

/** The details box of each outcome, as Figma draws it: the request, then what changed (in Brand at the end). */
function entries(
    t: TFunction,
    kind: Kind,
    request: ReplacementDetails,
    locale: string,
): SummaryEntry[] {
    const order = {
        id: 'order',
        label: t('common.order'),
        value: <bdi>{request.reference}</bdi>,
    };

    switch (kind) {
        case 'accepted':
            return [
                order,
                {
                    id: 'method',
                    label: t('panel.rows.method'),
                    value: t(
                        `methods.${request.inspection_method ?? 'customer_brings'}`,
                    ),
                },
                {
                    id: 'window',
                    label: t('results.inspection_window'),
                    value: t('results.inspection_window_value'),
                    emphasis: true,
                },
            ];
        case 'ready':
        case 'replaced':
            return [
                order,
                {
                    id: 'replacement',
                    label: t('confirm.replacement'),
                    value: request.product.name,
                },
                {
                    id: 'installment',
                    label: t('confirm.installment'),
                    value: planValue(t, request, locale),
                    emphasis: true,
                },
            ];
        case 'supplier':
            return [
                order,
                {
                    id: 'supplier',
                    label: t('panel.rows.supplier'),
                    value: t('panel.rows.supplier_value', {
                        days: request.supplier_days,
                    }),
                    emphasis: true,
                },
            ];
        default:
            return [
                order,
                {
                    id: 'reason',
                    label: t('reject.reason'),
                    value: t(`reasons.${request.rejection_reason ?? 'other'}`),
                },
            ];
    }
}

/**
 * The outcome of the last decision (MW-5.2 «قبلت الطلب للفحص», MW-5.3 «حجزنا البديل» / «سلّمت البديل», MW-5.4 «طلبت
 * البديل من المورد», the rejection and the warranty): what the customer was told and what changed; «العودة إلى
 * الاستبدال» goes back to the list.
 */
export function OutcomeDialog({
    kind,
    request,
    onClose,
}: {
    kind: Kind;
    request: ReplacementDetails;
    onClose: () => void;
}) {
    const { t, i18n } = useTranslation('replacements');
    const name = request.customer.first_name;
    const description =
        kind === 'accepted'
            ? t(
                  `results.accepted_${request.inspection_method ?? 'customer_brings'}`,
                  {
                      name,
                      product: productNoun(t, request),
                      branch: request.branch.name,
                      context:
                          request.customer.gender === 'female' &&
                          request.inspection_method !== 'store_driver_collects'
                              ? 'female'
                              : undefined,
                  },
              )
            : t(`results.${kind}_description`, { name });

    return (
        <ReplacementNotice
            title={t(`results.${kind}_title`)}
            icon={kind === 'supplier' ? PackageIcon : CheckmarkCircle02Icon}
            tone={
                kind === 'supplier' || kind === 'warranty'
                    ? 'warning'
                    : 'success'
            }
            heading={t(`results.${kind}_heading`, { name })}
            description={description}
            entries={entries(t, kind, request, i18n.language)}
            onClose={onClose}
            actions={
                <Button size="xl" onClick={onClose}>
                    {t('common.back_to_list')}
                </Button>
            }
        />
    );
}
