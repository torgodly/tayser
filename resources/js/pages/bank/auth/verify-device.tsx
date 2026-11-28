import {
    VerifyDeviceScreen,
    type CodeStepProps,
} from '@/features/auth/verify-device-screen';
import bank from '@/routes/bank';

export default function VerifyDevice(props: CodeStepProps) {
    return <VerifyDeviceScreen routes={bank} {...props} />;
}
