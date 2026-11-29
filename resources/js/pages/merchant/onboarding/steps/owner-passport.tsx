import { OwnerPassportStep } from '@/features/onboarding/owner-passport-step';
import type { StepPageProps } from '@/features/onboarding/types';

export default function OwnerPassportPage(props: StepPageProps) {
    return <OwnerPassportStep {...props} />;
}
