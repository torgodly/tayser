import { Head } from '@inertiajs/react';
import type { ComponentProps, ReactNode } from 'react';

import { PageHeader } from '@/components/page-header';
import { cn } from '@/lib/utils';

type PanelPageProps = ComponentProps<typeof PageHeader> & {
    children: ReactNode;
    contentClassName?: string;
};

/**
 * One page inside the shell's panel: the document title, the Panel Header and the content area (pt22, pb24, px24,
 * the App Shell "Content" frame). Every portal page renders through it inside the portal layout.
 */
export function PanelPage({
    children,
    contentClassName,
    ...header
}: PanelPageProps) {
    return (
        <>
            <Head title={header.title} />
            <PageHeader {...header} />
            <div
                className={cn(
                    'flex flex-1 flex-col gap-4.5 px-6 pt-5.5 pb-6',
                    contentClassName,
                )}
            >
                {children}
            </div>
        </>
    );
}
