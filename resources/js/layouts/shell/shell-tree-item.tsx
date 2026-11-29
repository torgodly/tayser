import { Link } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

import { Icon } from '@/components/ui/icon';
import { formatCount } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { ShellNavItem } from '@/types';

import { itemIcon } from './shell-icons';
import { useShell } from './shell-context';

type ShellTreeItemProps = {
    item: ShellNavItem;
    onNavigate?: () => void;
};

/**
 * Tree Nav Item (2173:1050), Level 0: h40, px10, gap8, radius 10; icon 20 at the inline start (Icon/Secondary, active
 * Icon/Brand); label Body/MD/Medium Text/Primary, active Body/MD/Bold Nav/Item-Active-Fg on Nav/Item-Active-Bg;
 * an optional count pill (Background/Muted, radius 8, Body/XS/Bold, «99+» above 99) at the inline end.
 */
export function ShellTreeItem({ item, onNavigate }: ShellTreeItemProps) {
    const { t, i18n } = useTranslation('shell');
    const { portal, counts } = useShell();
    const count = counts?.items[item.key] ?? 0;

    return (
        <Link
            href={item.href}
            aria-current={item.current ? 'page' : undefined}
            onClick={onNavigate}
            data-roving-item=""
            data-roving-active={item.current ? '' : undefined}
            className={cn(
                'group/item flex h-10 w-full items-center gap-2 rounded-[10px] px-2.5 text-sm font-medium text-foreground outline-none hover:bg-nav-hover focus-visible:shadow-focus',
                item.current &&
                    'bg-nav-active font-bold text-nav-active-foreground hover:bg-nav-active',
            )}
        >
            <Icon
                icon={itemIcon(portal, item.key)}
                size="md"
                className={
                    item.current ? 'text-icon-brand' : 'text-icon-secondary'
                }
            />
            <span className="min-w-0 flex-1 truncate">
                {t(`items.${portal}.${item.key}`)}
            </span>
            {count > 0 && (
                <span className="rounded-md bg-muted px-[7px] py-px text-2xs font-bold text-foreground-secondary tabular-nums">
                    {formatCount(count, i18n.language)}
                </span>
            )}
        </Link>
    );
}
