import type merchant from '@/routes/merchant';

/** The Wayfinder route tree every portal shares (sign-in, reset, invitations, home, sign-out). */
export type PortalRoutes = Pick<
    typeof merchant,
    'login' | 'password' | 'invitations' | 'logout' | 'dashboard'
>;
