import { Form } from '@inertiajs/react';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';

import { CheckOption } from '@/components/check-option';
import { FormMessage } from '@/components/form-message';
import { ReviewCell } from '@/features/onboarding/review-cell';
import { StepActions, StepScreen } from '@/features/onboarding/step-screen';
import type { StepPageProps } from '@/features/onboarding/types';
import { useReviewSummary } from '@/features/onboarding/use-review-summary';
import merchant from '@/routes/merchant';
import { focusFirstError } from '@/lib/focus-first-error';

/**
 * MW-0.4 step 8 «المراجعة والإرسال» (4106:19344): every part of the application with its summary (each opens its step
 * to edit), the accuracy confirmation, and «متابعة إلى الموافقات والتأكيد», which texts the owner the submission code.
 */
export function ReviewStep({ application }: StepPageProps) {
    const { t } = useTranslation('onboarding');
    const items = useReviewSummary(application);
    const [confirmed, setConfirmed] = useState(false);

    return (
        <StepScreen step={8}>
            <ul className="flex w-full flex-col rounded-2xl bg-subtle py-1">
                {items.map((item) => (
                    <ReviewCell
                        key={item.key}
                        icon={item.icon}
                        title={item.title}
                        detail={item.detail}
                        href={
                            item.step === null
                                ? null
                                : merchant.application.step(item.step)
                        }
                    />
                ))}
            </ul>
            <Form
                onError={() => focusFirstError()}
                noValidate
                {...merchant.application.sendCode.form()}
                className="flex w-full flex-col gap-4"
            >
                {({ errors, processing }) => (
                    <>
                        <CheckOption
                            name="accuracy"
                            label={t('review.confirm')}
                            checked={confirmed}
                            onCheckedChange={setConfirmed}
                        />
                        {(errors.onboarding ?? errors.code) !== undefined && (
                            <FormMessage>
                                {errors.onboarding ?? errors.code}
                            </FormMessage>
                        )}
                        <StepActions
                            step={8}
                            processing={processing}
                            nextLabel={t('review.submit')}
                            disabled={!confirmed}
                        />
                    </>
                )}
            </Form>
        </StepScreen>
    );
}
