import { ReviewStep } from '@/features/onboarding/review-step';
import type { StepPageProps } from '@/features/onboarding/types';

export default function ReviewPage(props: StepPageProps) {
    return <ReviewStep {...props} />;
}
