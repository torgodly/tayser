import { Form } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

import { CheckOption } from '@/components/check-option';
import { RadioCard } from '@/components/radio-card';
import { FormMessage } from '@/components/form-message';
import { RadioGroup } from '@/components/ui/radio-group';
import { StepActions, StepScreen } from '@/features/onboarding/step-screen';
import type { StepPageProps } from '@/features/onboarding/types';
import merchant from '@/routes/merchant';
import { focusFirstError } from '@/lib/focus-first-error';

/** Hours to answer an order under manual acceptance (MW «Deadlines»: 24 h, then auto-reject). */
const RESPONSE_HOURS = 24;

const MONTHS = [3, 6, 12] as const;

/**
 * MW-0.4 step 7 «إعدادات البيع» (4106:19185): how orders are accepted (Radio Cards), the installment durations offered
 * and how customers receive their goods (Checkboxes); branches can change them later.
 */
export function SalesSettingsStep({ application }: StepPageProps) {
    const { t } = useTranslation('onboarding');
    const saved = application.sales_settings;
    const months = saved?.plan_months ?? [...MONTHS];

    return (
        <StepScreen step={7}>
            <Form
                onError={() => focusFirstError()}
                noValidate
                {...merchant.application.salesSettings.form()}
                className="flex w-full flex-col gap-4"
            >
                {({ errors, processing }) => (
                    <>
                        <div className="flex w-full flex-col gap-3">
                            <input
                                type="hidden"
                                name="response_hours"
                                value={RESPONSE_HOURS}
                            />
                            <p className="text-sm font-bold text-foreground">
                                {t('sales.acceptance')}
                            </p>
                            <RadioGroup
                                name="acceptance_mode"
                                defaultValue={
                                    saved?.acceptance_mode ?? 'manual'
                                }
                                aria-label={t('sales.acceptance')}
                            >
                                <RadioCard
                                    value="manual"
                                    title={t('sales.manual')}
                                    description={t('sales.manual_description')}
                                />
                                <RadioCard
                                    value="auto"
                                    title={t('sales.auto')}
                                    description={t('sales.auto_description')}
                                />
                            </RadioGroup>
                            <p className="text-sm font-bold text-foreground">
                                {t('sales.durations')}
                            </p>
                            {MONTHS.map((month) => (
                                <CheckOption
                                    key={month}
                                    name="plan_months[]"
                                    value={String(month)}
                                    label={t(`sales.months_${month}`)}
                                    description={
                                        month === 12
                                            ? t('sales.months_hint')
                                            : undefined
                                    }
                                    defaultChecked={months.includes(month)}
                                />
                            ))}
                            {errors.plan_months !== undefined && (
                                <FormMessage>{errors.plan_months}</FormMessage>
                            )}
                            <p className="text-sm font-bold text-foreground">
                                {t('sales.pickup_methods')}
                            </p>
                            <CheckOption
                                name="offers_delivery"
                                value="1"
                                label={t('sales.delivery')}
                                description={t('sales.delivery_hint')}
                                defaultChecked={saved?.offers_delivery ?? true}
                            />
                            <CheckOption
                                name="offers_pickup"
                                value="1"
                                label={t('sales.pickup')}
                                description={t('sales.pickup_hint')}
                                defaultChecked={saved?.offers_pickup ?? true}
                            />
                            {errors.offers_pickup !== undefined && (
                                <FormMessage>
                                    {errors.offers_pickup}
                                </FormMessage>
                            )}
                            <p className="text-xs text-muted-foreground">
                                {t('sales.later')}
                            </p>
                        </div>
                        <StepActions step={7} processing={processing} />
                    </>
                )}
            </Form>
        </StepScreen>
    );
}
