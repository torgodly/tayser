import { LoginScreen } from '@/features/auth/login-screen';
import bank from '@/routes/bank';

export default function Login() {
    return <LoginScreen portal="bank" routes={bank} />;
}
