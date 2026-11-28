import { usePage } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

export type DashboardProps = {
    organization: string;
    branch: string | null;
};

/** Who is signed in, where; the real dashboards arrive with each portal's phase. */
export function DashboardSummary({ organization, branch }: DashboardProps) {
    const { t } = useTranslation(['auth', 'roles']);
    const { user } = usePage().props.auth;

    return (
        <section
            aria-labelledby="dashboard-title"
            className="flex flex-col gap-2"
        >
            <h1 id="dashboard-title" className="text-xl font-bold">
                {t('dashboard.welcome', { name: user?.name ?? '' })}
            </h1>
            <p className="text-muted-foreground">
                {user?.role === null || user?.role === undefined
                    ? t('dashboard.organization', { organization })
                    : t('dashboard.organization_role', {
                          organization,
                          role: t(`roles:${user.role}`),
                      })}
            </p>
            {branch !== null && (
                <p className="text-muted-foreground">
                    {t('dashboard.branch', { branch })}
                </p>
            )}
            <p>{t('dashboard.placeholder')}</p>
        </section>
    );
}
