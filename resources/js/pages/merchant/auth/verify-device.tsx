import type { CodeStepProps } from '@/features/auth/code-step-form';
import { VerifyDeviceScreen } from '@/features/auth/verify-device-screen';
import merchant from '@/routes/merchant';

export default function VerifyDevice(props: CodeStepProps) {
    return (
        <VerifyDeviceScreen {...props} portal="merchant" routes={merchant} />
    );
}
