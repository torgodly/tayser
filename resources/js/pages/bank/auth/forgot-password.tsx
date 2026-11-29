import { ForgotPasswordScreen } from '@/features/auth/forgot-password-screen';
import bank from '@/routes/bank';

export default function ForgotPassword() {
    return <ForgotPasswordScreen portal="bank" routes={bank} />;
}
