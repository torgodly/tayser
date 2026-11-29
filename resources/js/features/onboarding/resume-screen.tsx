import { NoteEditIcon } from '@hugeicons/core-free-icons';
import { Link } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

import { InfoRows } from '@/components/info-rows';
import { ResultPanel } from '@/components/result-panel';
import { buttonVariants } from '@/components/ui/button';
import { OnboardingFrame } from '@/features/onboarding/onboarding-frame';
import { stepSlug } from '@/features/onboarding/step-slugs';
import type { Application } from '@/features/onboarding/types';
import { formatDate } from '@/lib/format';
import merchant from '@/routes/merchant';

/**
 * MW-0.4 «استكمال الطلب» (4128:41021): back to an unfinished application (kept 30 days from the last save): when it
 * was saved, how many steps are done, the next one, and «المتابعة من الخطوة N». «البدء من جديد» reopens step 1 with
 * the data kept.
 */
export function ResumeScreen({ application }: { application: Application }) {
    const { t, i18n } = useTranslation('onboarding');
    const step = application.resume_step;

    return (
        <OnboardingFrame
            title={t('resume.title')}
            current={step}
            variant="review"
        >
            <ResultPanel
                layout="screen"
                tone="brand"
                icon={NoteEditIcon}
                title={t('resume.title')}
                description={t('resume.description', { step })}
                actions={
                    <>
                        <Link
                            href={merchant.application.step(stepSlug(step))}
                            className={buttonVariants({ size: 'lg' })}
                        >
                            {t('resume.continue', { step })}
                        </Link>
                        <Link
                            href={merchant.application.step(stepSlug(1))}
                            className={buttonVariants({
                                variant: 'ghost',
                                size: 'lg',
                            })}
                        >
                            {t('resume.restart')}
                        </Link>
                    </>
                }
            >
                <InfoRows
                    rows={[
                        {
                            label: t('resume.saved_at'),
                            value: formatDate(
                                application.saved_at,
                                i18n.language,
                                { dateStyle: 'medium', timeStyle: 'short' },
                            ),
                        },
                        {
                            label: t('resume.completed'),
                            value: t('step_of', {
                                step: application.completed_steps,
                                total: 8,
                            }),
                        },
                        {
                            label: t('resume.next'),
                            value: t(`steps.${step}`),
                            tone: 'success',
                        },
                    ]}
                />
            </ResultPanel>
        </OnboardingFrame>
    );
}
