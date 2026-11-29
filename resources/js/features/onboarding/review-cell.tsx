import { ArrowRight01Icon } from '@hugeicons/core-free-icons';
import { Link } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

import { Icon, type IconProps } from '@/components/ui/icon';
import type { RouteDefinition } from '@/wayfinder';

type ReviewCellProps = {
    icon: IconProps['icon'];
    title: string;
    detail: string;
    href: RouteDefinition<'get'> | null;
    /** Opens a document in a new tab (MW-0.5 «اتفاقية التاجر») instead of editing a step. */
    newTab?: { label: string; onOpen: () => void };
};

/**
 * One List Cell of the review (MW-0.4 step 8, 331:161): px16 py12, gap 12, Border/Subtle under it; a 40 px round
 * Background/Subtle tile with the step's icon, the title (Body/LG/Medium) over the summary (Body/SM/Regular,
 * Text/Tertiary), and the 18 px chevron that opens the step to edit it.
 */
export function ReviewCell({
    icon,
    title,
    detail,
    href,
    newTab,
}: ReviewCellProps) {
    const { t } = useTranslation('onboarding');

    const content = (
        <>
            <span className="flex size-10 shrink-0 items-center justify-center rounded-full bg-subtle text-icon">
                <Icon icon={icon} />
            </span>
            <span className="flex min-w-0 flex-1 flex-col gap-0.5 text-start">
                <span className="text-base font-medium text-foreground">
                    {title}
                </span>
                <span className="text-xs text-muted-foreground">{detail}</span>
            </span>
        </>
    );

    const chevron = (
        <Icon
            icon={ArrowRight01Icon}
            size={18}
            className="text-icon-secondary"
        />
    );
    const linkClass =
        'flex w-full items-center gap-3 px-4 py-3 outline-none hover:bg-hover focus-visible:shadow-focus';

    return (
        <li className="border-b border-border-subtle last:border-b-0">
            {href === null ? (
                <div className="flex w-full items-center gap-3 px-4 py-3">
                    {content}
                </div>
            ) : newTab !== undefined ? (
                <a
                    href={href.url}
                    target="_blank"
                    rel="noopener"
                    aria-label={newTab.label}
                    onClick={newTab.onOpen}
                    className={linkClass}
                >
                    {content}
                    {chevron}
                </a>
            ) : (
                <Link
                    href={href}
                    aria-label={t('review.edit', { step: title })}
                    className={linkClass}
                >
                    {content}
                    {chevron}
                </Link>
            )}
        </li>
    );
}
