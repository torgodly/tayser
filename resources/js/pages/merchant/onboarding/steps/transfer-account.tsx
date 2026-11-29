import { TransferAccountStep } from '@/features/onboarding/transfer-account-step';
import type { StepPageProps } from '@/features/onboarding/types';

export default function TransferAccountPage(props: StepPageProps) {
    return <TransferAccountStep {...props} />;
}
