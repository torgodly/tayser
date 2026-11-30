import { createContext, use, type ReactNode } from 'react';

import { Badge } from '@/components/ui/badge';
import { Icon, type IconProps } from '@/components/ui/icon';
import { cn } from '@/lib/utils';

/** Trailing actions an ancestor adds to every PageHeader below it (a portal's global "تحتاج إجراء" and handover). */
export const PageHeaderExtrasContext = createContext<ReactNode>(null);

type PageHeaderProps = {
    title: string;
    description?: ReactNode;
    icon?: IconProps['icon'];
    count?: string;
    breadcrumbs?: ReactNode;
    actions?: ReactNode;
    className?: string;
    /** The page's name when the visible title is not (a greeting); read by the page-change announcement. */
    pageName?: string;
};

/**
 * Panel Header · Shell (470:279): 84 high, px24, py18, gap14, Border/Subtle below. At the inline start a 48 px icon box
 * (Shell/Card, radius 12, 24 px icon) and the title block (Heading/MD 20/30 with an optional sm success count badge;
 * Body/MD/Regular Text/Tertiary line, one line: a long org or branch truncates, full text in the native tooltip); page
 * actions (gap 8) at the inline end, then any shell extras. The title block keeps at least 192 px, so on a narrow
 * panel the actions wrap under it instead of squeezing the title to «ا…» (QA MW2 M12). The h1 takes focus after a page change.
 */
export function PageHeader({
    title,
    description,
    icon,
    count,
    breadcrumbs,
    actions,
    className,
    pageName,
}: PageHeaderProps) {
    const extras = use(PageHeaderExtrasContext);

    return (
        <header
            data-slot="page-header"
            data-page-name={pageName ?? title}
            className={cn(
                'flex min-h-21 flex-wrap items-center gap-3.5 border-b border-border-subtle px-6 pt-3.5 pb-3.25',
                className,
            )}
        >
            {icon !== undefined && (
                <span className="flex size-12 shrink-0 items-center justify-center rounded-lg border border-shell-card-border bg-shell-card text-icon">
                    <Icon icon={icon} size="lg" />
                </span>
            )}
            <div className="flex min-w-48 flex-1 flex-col gap-1">
                {breadcrumbs}
                <div className="flex items-center gap-2">
                    <h1
                        tabIndex={-1}
                        className="truncate text-xl font-bold text-foreground outline-none"
                    >
                        {title}
                    </h1>
                    {count !== undefined && (
                        <Badge
                            tone="success"
                            size="sm"
                            className="tabular-nums"
                        >
                            {count}
                        </Badge>
                    )}
                </div>
                {description !== undefined && (
                    <p
                        className="truncate text-sm text-muted-foreground"
                        title={
                            typeof description === 'string'
                                ? description
                                : undefined
                        }
                    >
                        {description}
                    </p>
                )}
            </div>
            {(actions !== undefined || extras !== null) && (
                <div className="flex flex-wrap items-center gap-2">
                    {actions}
                    {extras}
                </div>
            )}
        </header>
    );
}
