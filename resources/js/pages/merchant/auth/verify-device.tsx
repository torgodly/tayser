import {
    VerifyDeviceScreen,
    type CodeStepProps,
} from '@/features/auth/verify-device-screen';
import merchant from '@/routes/merchant';

export default function VerifyDevice(props: CodeStepProps) {
    return <VerifyDeviceScreen routes={merchant} {...props} />;
}
