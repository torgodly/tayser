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
    /** The step being filled: steps up to it get a filled marker (●), the rest an empty one (○). */
    current?: number;
    /** `review`: the application is with Tayser (MW-0.6, result screens): the panel says when we answer. */
    variant?: 'steps' | 'review';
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
        variant === 'review'
            ? undefined
            : LINES.map((line) =>
                  line
                      .map((step) =>
                          t('brand.step', {
                              marker: t(
                                  step <= current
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
                title: t('brand.title'),
                description: t(
                    variant === 'review'
                        ? 'brand.review_description'
                        : 'brand.description',
                ),
                lines,
            }}
        >
            {children}
        </AuthShell>
    );
}
