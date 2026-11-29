import { CommercialRegisterStep } from '@/features/onboarding/commercial-register-step';
import type { StepPageProps } from '@/features/onboarding/types';

export default function CommercialRegisterPage(props: StepPageProps) {
    return <CommercialRegisterStep {...props} />;
}
