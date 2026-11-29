import { ResetPasswordScreen } from '@/features/auth/reset-password-screen';
import bank from '@/routes/bank';

export default function ResetPassword() {
    return <ResetPasswordScreen portal="bank" routes={bank} />;
}
