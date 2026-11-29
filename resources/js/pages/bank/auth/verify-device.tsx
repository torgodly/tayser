import type { CodeStepProps } from '@/features/auth/code-step-form';
import { VerifyDeviceScreen } from '@/features/auth/verify-device-screen';
import bank from '@/routes/bank';

export default function VerifyDevice(props: CodeStepProps) {
    return <VerifyDeviceScreen {...props} portal="bank" routes={bank} />;
}
