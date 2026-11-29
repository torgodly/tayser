import { Link } from '@inertiajs/react';
import { Clock01Icon } from '@hugeicons/core-free-icons';
import { useTranslation } from 'react-i18next';

import { EmptyState } from '@/components/empty-state';
import { PanelPage } from '@/components/panel-page';
import { buttonVariants } from '@/components/ui/button';
import type { IconProps } from '@/components/ui/icon';
import type { PortalKey } from '@/types';

export type PlaceholderProps = { page: string };

type PlaceholderScreenProps = PlaceholderProps & {
    portal: PortalKey;
    icon: IconProps['icon'];
    homeUrl: string;
};

/** A nav page that is not built yet: its Panel Header and a page-size "قريباً" empty state with a way home. */
export function PlaceholderScreen({
    portal,
    page,
    icon,
    homeUrl,
}: PlaceholderScreenProps) {
    const { t } = useTranslation('shell');

    return (
        <PanelPage
            title={t(`items.${portal}.${page}`)}
            icon={icon}
            contentClassName="items-center justify-center"
        >
            <EmptyState
                size="page"
                icon={Clock01Icon}
                title={t('placeholder.title')}
                description={t('placeholder.description')}
                action={
                    <Link
                        href={homeUrl}
                        className={buttonVariants({ variant: 'outline' })}
                    >
                        {t('placeholder.back')}
                    </Link>
                }
            />
        </PanelPage>
    );
}
