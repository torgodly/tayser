import { BusinessStep } from '@/features/onboarding/business-step';
import type { StepPageProps } from '@/features/onboarding/types';

export default function BusinessPage(props: StepPageProps) {
    return <BusinessStep {...props} />;
}
