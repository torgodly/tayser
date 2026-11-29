import { Link } from '@inertiajs/react';
import { useRef } from 'react';
import { useTranslation } from 'react-i18next';

import { Icon } from '@/components/ui/icon';
import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { useRovingFocus } from '@/hooks/use-roving-focus';
import { cn } from '@/lib/utils';
import type { ShellNavGroup } from '@/types';

import { useShell } from './shell-context';
import { railIcons } from './shell-icons';
import { ShellNotifications } from './shell-notifications';

type ShellRailProps = {
    selected: string | null;
    onSelect: (group: string) => void;
    /** The inline-end arrow: move focus into the tree panel. */
    onEnterTree?: () => void;
};

/**
 * Rail Item (2173:1063): 40 × 40, radius 12; Icon/Secondary, hover Nav/Item-Hover-Bg (= Shell/Bg as drawn, DS-G16),
 * active Background/Brand. The section holding the current page keeps an Icon/Brand glyph while another is open.
 */
export const railItemClasses =
    'relative flex size-10 shrink-0 items-center justify-center rounded-lg text-icon-secondary outline-none hover:bg-nav-hover focus-visible:shadow-focus aria-[current=location]:not-aria-pressed:text-icon-brand aria-pressed:bg-primary aria-pressed:text-primary-foreground';

/** The 8 px Brand dot of a rail item with something new (2px Surface ring), at its top inline end. */
const railDot =
    'absolute end-1.5 top-1.5 size-2 rounded-full bg-primary ring-2 ring-surface';

/**
 * The 64 px icon rail of Sidebar · Tree (px12, py16, gap8, Border/Subtle on the inline end): the 40 px «ت» mark, the
 * portal's sections, a spacer, then notifications, help and settings. A section button switches the tree panel. One
 * Tab stop (the open section): ↑/↓, Home/End move, the inline-end arrow enters the tree.
 */
export function ShellRail({ selected, onSelect, onEnterTree }: ShellRailProps) {
    const { t } = useTranslation('shell');
    const navRef = useRef<HTMLElement>(null);
    const roving = useRovingFocus(navRef, { onInlineEnd: onEnterTree });
    const { portal, shell, counts, homeUrl, pageHelp } = useShell();
    const groups = shell.navigation.groups;
    const current = shell.navigation.current.group;
    const hasNews = (group: ShellNavGroup) =>
        group.items.some((item) => (counts?.items[item.key] ?? 0) > 0);

    const railButton = (group: ShellNavGroup) => (
        <Tooltip key={group.key}>
            <TooltipTrigger
                render={
                    <button
                        type="button"
                        aria-pressed={selected === group.key}
                        data-roving-item=""
                        data-roving-active={
                            selected === group.key ? '' : undefined
                        }
                        aria-current={
                            current === group.key ? 'location' : undefined
                        }
                        aria-label={t(`groups.${portal}.${group.key}`)}
                        data-tour={group.key}
                        onClick={() =>
                            group.key === 'help' && pageHelp
                                ? pageHelp()
                                : onSelect(group.key)
                        }
                        className={railItemClasses}
                    />
                }
            >
                <Icon icon={railIcons[portal][group.key]} size="md" />
                {hasNews(group) && selected !== group.key && (
                    <span aria-hidden="true" className={railDot} />
                )}
            </TooltipTrigger>
            <TooltipContent side="inline-end">
                {t(`groups.${portal}.${group.key}`)}
            </TooltipContent>
        </Tooltip>
    );

    return (
        <nav
            ref={navRef}
            {...roving}
            aria-label={t('sections')}
            className="flex h-full w-16 shrink-0 flex-col items-center gap-2 border-e border-border-subtle px-3 py-4"
        >
            <Link
                href={homeUrl}
                aria-label={t('home')}
                data-roving-item=""
                className="flex size-10 shrink-0 items-center justify-center rounded-lg bg-primary text-lg font-bold text-primary-foreground outline-none focus-visible:shadow-focus"
            >
                <span aria-hidden="true">{'ت'}</span>
            </Link>
            <span aria-hidden="true" className="size-2 shrink-0" />
            {groups.filter((group) => !group.bottom).map(railButton)}
            <span aria-hidden="true" className="flex-1" />
            <ShellNotifications
                className={cn(railItemClasses, 'aria-expanded:bg-nav-hover')}
                dotClassName={cn(railDot, 'bg-destructive')}
            />
            {groups.filter((group) => group.bottom).map(railButton)}
        </nav>
    );
}
