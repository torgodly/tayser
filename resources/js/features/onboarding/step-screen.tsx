import { Link } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { useTranslation } from 'react-i18next';

import { Button, buttonVariants } from '@/components/ui/button';
import { OnboardingFrame } from '@/features/onboarding/onboarding-frame';
import { StepBar } from '@/features/onboarding/step-bar';
import { STEP_SLUGS } from '@/features/onboarding/step-slugs';
import { useFlashToast } from '@/hooks/use-flash-toast';
import merchant from '@/routes/merchant';

/**
 * One application step (MW-0.4 1–8): the step bar, the step's title (Heading/LG) and its form, all in the column's
 * 16 px stack.
 */
export function StepScreen({
    step,
    children,
}: {
    step: number;
    children: ReactNode;
}) {
    const { t } = useTranslation('onboarding');

    useFlashToast({
        document_uploaded: t('toasts.document_uploaded'),
        document_read: t('toasts.document_read'),
    });

    return (
        <OnboardingFrame title={t(`steps.${step}`)} current={step}>
            <StepBar step={step} />
            <h1 className="text-2xl font-bold text-foreground">
                {t(`steps.${step}`)}
            </h1>
            {children}
        </OnboardingFrame>
    );
}

/**
 * The step's buttons: «التالي» (Primary lg, submits) and «السابق» (Secondary lg, back one step), equal halves with a
 * 12 gap; step 1 has «التالي» only.
 */
export function StepActions({
    step,
    processing,
    nextLabel,
    disabled = false,
}: {
    step: number;
    processing: boolean;
    nextLabel?: string;
    disabled?: boolean;
}) {
    const { t } = useTranslation('onboarding');
    const previous = STEP_SLUGS[step - 2];

    return (
        <div className="flex w-full gap-3 *:flex-1">
            <Button
                type="submit"
                size="lg"
                loading={processing}
                disabled={disabled}
            >
                {nextLabel ?? t('actions.next')}
            </Button>
            {previous !== undefined && (
                <Link
                    href={merchant.application.step(previous)}
                    className={buttonVariants({
                        variant: 'secondary',
                        size: 'lg',
                    })}
                >
                    {t('actions.previous')}
                </Link>
            )}
        </div>
    );
}
