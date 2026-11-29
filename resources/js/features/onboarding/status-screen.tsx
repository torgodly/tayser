import { useTranslation } from 'react-i18next';

import { DecisionStatus } from '@/features/onboarding/decision-status';
import { MissingItemsStatus } from '@/features/onboarding/missing-items-status';
import { OnboardingFrame } from '@/features/onboarding/onboarding-frame';
import { ReviewStatus } from '@/features/onboarding/review-status';
import type { Application } from '@/features/onboarding/types';
import { useFlashToast } from '@/hooks/use-flash-toast';

/** MW-0.6 «حالة الطلب»: under review, missing items, rejected or activated. */
export function StatusScreen({ application }: { application: Application }) {
    const { t } = useTranslation('onboarding');

    useFlashToast({ document_uploaded: t('toasts.document_uploaded') });

    return (
        <OnboardingFrame title={t('brand.title')} variant="review">
            {application.status === 'missing_info' ? (
                <MissingItemsStatus application={application} />
            ) : application.status === 'rejected' ||
              application.status === 'activated' ? (
                <DecisionStatus application={application} />
            ) : (
                <ReviewStatus application={application} />
            )}
        </OnboardingFrame>
    );
}
