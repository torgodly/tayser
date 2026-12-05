import { useTranslation } from 'react-i18next';

import { DetailSheet } from '@/components/detail-sheet';
import { SummaryList } from '@/components/summary-list';

import { installmentState, stateTones } from './installment-state';
import { dayMonth } from './installment-text';
import { PanelHeading } from './panel-heading';
import { PlanSchedule } from './plan-schedule';
import { planSummary } from './plan-summary';
import type { PlanDetails } from './types';

/**
 * The customer's installments (MW-6.2 Drawer 4176:82907, 480 at the inline end, p24 gap16): «نوري ح. · TS-10431» and
 * the close; the installment's tag («محاولة ثانية 26 نوفمبر», «قسط نُقل لآخر الخطة», «نقل مرتبه إلى مصرف آخر»), its
 * amount (Heading/2XL) and «قسط شهري · TS-10431 · تلفزيون TCL 55»; the plan's details box and its schedule.
 */
export function PlanPanel({
    plan,
    onClose,
}: {
    plan: PlanDetails;
    /** Closes the panel; focus goes back to the row that opened it. */
    onClose: (publicId: string) => void;
}) {
    const { t, i18n } = useTranslation('installments');
    const focus =
        plan.installments.find((line) => line.public_id === plan.focus) ??
        plan.installments[0];
    const state =
        focus === undefined ? null : installmentState(focus, plan.salary_moved);
    const values = { reference: plan.order_reference, product: plan.product };

    return (
        <DetailSheet
            title={t('plan.title', {
                customer: plan.customer,
                reference: plan.order_reference,
            })}
            variant="flow"
            open
            onOpenChange={(next) => !next && onClose(plan.focus)}
            focusTitle
        >
            {focus !== undefined && state !== null && (
                <PanelHeading
                    tone={stateTones[state]}
                    tag={t(`plan.tag.${state}`, {
                        day: dayMonth(
                            state === 'failed'
                                ? focus.retry_on
                                : (focus.deducted_at ?? focus.deduct_on),
                            i18n.language,
                        ),
                    })}
                    dirham={focus.amount}
                    meta={t(
                        plan.product === null
                            ? 'plan.meta_no_product'
                            : 'plan.meta',
                        values,
                    )}
                />
            )}
            <SummaryList entries={planSummary(t, plan, i18n.language)} />
            <PlanSchedule plan={plan} />
        </DetailSheet>
    );
}
