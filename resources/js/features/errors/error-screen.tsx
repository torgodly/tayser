import {
    AlertCircleIcon,
    Clock01Icon,
    LockKeyIcon,
    Search01Icon,
    Settings02Icon,
} from '@hugeicons/core-free-icons';
import { Head, Link } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

import { EmptyState } from '@/components/empty-state';
import { PanelPage } from '@/components/panel-page';
import { Button, buttonVariants } from '@/components/ui/button';
import type { IconProps } from '@/components/ui/icon';

/** What each status says and shows (Empty State 317:253 kinds); any other status reads as a server error. */
const statuses = {
    403: { kind: 'empty', icon: LockKeyIcon, reload: false },
    404: { kind: 'no_results', icon: Search01Icon, reload: false },
    419: { kind: 'empty', icon: Clock01Icon, reload: true },
    429: { kind: 'empty', icon: Clock01Icon, reload: true },
    500: { kind: 'error', icon: AlertCircleIcon, reload: true },
    503: { kind: 'offline', icon: Settings02Icon, reload: true },
} as const satisfies Record<
    number,
    {
        kind: 'empty' | 'no_results' | 'error' | 'offline';
        icon: IconProps['icon'];
        reload: boolean;
    }
>;

export type ErrorStatus = keyof typeof statuses;

export const errorStatus = (status: number): ErrorStatus =>
    status in statuses ? (status as ErrorStatus) : 500;

type ErrorScreenProps = {
    status: number;
    homeUrl: string;
    /** Inside a portal shell: the Panel Header names the page; the public frame has only the state. */
    inShell: boolean;
};

/**
 * The app's error page (403, 404, 419, 429, 500, 503): Figma draws no error frame, so it is the kit's page-size Empty
 * State (64 icon, Heading/SM title, Body/MD description) with the way back home, and «تحديث الصفحة» first where trying
 * again can help. It never shows the exception, only what happened and what to do.
 */
export function ErrorScreen({ status, homeUrl, inShell }: ErrorScreenProps) {
    const { t } = useTranslation('errors');
    const code = errorStatus(status);
    const config = statuses[code];
    const state = (
        <EmptyState
            kind={config.kind}
            icon={config.icon}
            size="page"
            title={t(`${code}.title`)}
            description={t(`${code}.description`)}
            action={
                <>
                    {config.reload && (
                        <Button
                            type="button"
                            onClick={() => window.location.reload()}
                        >
                            {t('reload')}
                        </Button>
                    )}
                    <Link
                        href={homeUrl}
                        className={buttonVariants({
                            variant: config.reload ? 'outline' : 'default',
                        })}
                    >
                        {t('home')}
                    </Link>
                </>
            }
        />
    );

    if (!inShell) {
        return (
            <>
                <Head title={t(`${code}.page`)} />
                {state}
            </>
        );
    }

    return (
        <PanelPage
            title={t(`${code}.page`)}
            icon={config.icon}
            contentClassName="items-center justify-center"
        >
            {state}
        </PanelPage>
    );
}
