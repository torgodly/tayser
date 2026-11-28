import { Head, Link } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

import { AuthCard } from '@/components/auth-card';
import { buttonVariants } from '@/components/ui/button';
import type { PortalKey } from '@/types/portal';
import type { RouteDefinition } from '@/wayfinder';

type PortalChooserProps = {
    title: string;
    portals: { key: PortalKey; href: RouteDefinition<'get'> }[];
};

/** The public root: pick the portal of your organization, then sign in there. */
export function PortalChooser({ title, portals }: PortalChooserProps) {
    const { t } = useTranslation('auth');

    return (
        <>
            <Head title={title} />
            <AuthCard title={title} description={t('chooser.description')}>
                <nav aria-label={title}>
                    <ul className="flex flex-col gap-3">
                        {portals.map((portal) => (
                            <li key={portal.key}>
                                <Link
                                    href={portal.href}
                                    className={buttonVariants({
                                        variant: 'outline',
                                        size: 'lg',
                                        className:
                                            'h-auto w-full flex-col items-start gap-0.5 py-3 text-start',
                                    })}
                                >
                                    <span className="font-medium">
                                        {t(`portals.${portal.key}`)}
                                    </span>
                                    <span className="text-xs text-muted-foreground">
                                        {t(`chooser.${portal.key}`)}
                                    </span>
                                </Link>
                            </li>
                        ))}
                    </ul>
                </nav>
            </AuthCard>
        </>
    );
}
