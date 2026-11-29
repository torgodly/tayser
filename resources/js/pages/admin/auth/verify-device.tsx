import type { CodeStepProps } from '@/features/auth/code-step-form';
import { VerifyDeviceScreen } from '@/features/auth/verify-device-screen';
import admin from '@/routes/admin';

export default function VerifyDevice(props: CodeStepProps) {
    return <VerifyDeviceScreen {...props} portal="admin" routes={admin} />;
}
