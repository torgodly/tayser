import { LoginScreen } from '@/features/auth/login-screen';
import admin from '@/routes/admin';

export default function Login() {
    return <LoginScreen portal="admin" routes={admin} />;
}
