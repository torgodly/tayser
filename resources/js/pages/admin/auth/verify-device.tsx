import {
    VerifyDeviceScreen,
    type CodeStepProps,
} from '@/features/auth/verify-device-screen';
import admin from '@/routes/admin';

export default function VerifyDevice(props: CodeStepProps) {
    return <VerifyDeviceScreen routes={admin} {...props} />;
}
