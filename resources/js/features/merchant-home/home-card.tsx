import { Link } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { cn } from '@/lib/utils';

type HomeCardProps = {
    title: string;
    sub?: string;
    link?: { label: string; href: string };
    /** A status badge after the title («قيد المراجعة»). */
    badge?: ReactNode;
    /** Names the card as a step of the home tour. */
    tour?: string;
    children: ReactNode;
    className?: string;
};

/**
 * A home dashboard card (MW-1.0 «Card / …», 4103:40214) with Card Header · Shell (468:404): Shell/Card, radius 16, p20,
 * gap 14; a Body/LG/Bold title over a Body/SM/Regular tertiary line at the start and an optional Body/SM/Bold brand
 * link at the end.
 */
export function HomeCard({
    title,
    sub,
    link,
    badge,
    tour,
    children,
    className,
}: HomeCardProps) {
    return (
        <section
            aria-label={title}
            data-tour={tour}
            className={cn(
                'flex min-w-0 flex-col gap-3.5 rounded-xl border border-shell-card-border bg-shell-card p-5',
                className,
            )}
        >
            <header className="flex items-start gap-2">
                <div className="flex min-w-0 flex-1 flex-col gap-0.75">
                    <div className="flex items-center gap-2">
                        <h2 className="text-base font-bold text-foreground">
                            {title}
                        </h2>
                        {badge}
                    </div>
                    {sub !== undefined && (
                        <p className="text-xs text-muted-foreground">{sub}</p>
                    )}
                </div>
                {link !== undefined && (
                    <Link
                        href={link.href}
                        className="rounded-xs text-xs font-bold text-brand-subtle-foreground outline-none hover:underline focus-visible:shadow-focus"
                    >
                        {link.label}
                    </Link>
                )}
            </header>
            {children}
        </section>
    );
}
