import type { ReactNode } from 'react';
import { useTranslation } from 'react-i18next';

import { AuthShell } from '@/components/auth-shell';

/** The brand panel lists the eight steps on three lines, as drawn. */
const LINES = [
    [1, 2, 3],
    [4, 5, 6],
    [7, 8],
];

type OnboardingFrameProps = {
    title: string;
    /** The step being filled (●): the steps before it are done (✓), the rest still to come (○). */
    current?: number;
    /**
     * `review`: the application is with Tayser (MW-0.6, result screens): the panel says when we answer. `approved`:
     * MW-0.5, «تم قبول طلبك · بقي تأكيد الاتفاقية بالرمز» (4107:17321).
     */
    variant?: 'steps' | 'review' | 'approved';
    children: ReactNode;
};

/**
 * The store application's frame (MW-0.4 … MW-0.6): the public AuthShell, 480 wide, with the «طلب انضمام المتجر»
 * brand panel: the step list while filling in, or the two-business-day promise once submitted.
 */
export function OnboardingFrame({
    title,
    current = 1,
    variant = 'steps',
    children,
}: OnboardingFrameProps) {
    const { t } = useTranslation('onboarding');
    const lines =
        variant !== 'steps'
            ? undefined
            : LINES.map((line) =>
                  line
                      .map((step) =>
                          t('brand.step', {
                              marker: t(
                                  step < current
                                      ? 'brand.marker_done'
                                      : step === current
                                        ? 'brand.marker_on'
                                        : 'brand.marker_off',
                              ),
                              number: step,
                              label: t(`steps.${step}`),
                          }),
                      )
                      .join(t('brand.separator')),
              );

    return (
        <AuthShell
            title={title}
            width="wide"
            brand={{
                title: t(
                    variant === 'approved'
                        ? 'brand.approved_title'
                        : 'brand.title',
                ),
                description: t(
                    variant === 'steps'
                        ? 'brand.description'
                        : `brand.${variant}_description`,
                ),
                lines,
            }}
        >
            {children}
        </AuthShell>
    );
}
