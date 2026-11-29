import {
    PlusSignIcon,
    Search01Icon,
    UnfoldMoreIcon,
} from '@hugeicons/core-free-icons';
import { useTranslation } from 'react-i18next';

import { toast } from '@/components/ui/sonner';
import { Icon } from '@/components/ui/icon';
import { Kbd } from '@/components/ui/kbd';

import { useShell } from './shell-context';

/**
 * The tree panel's top (Sidebar · Tree 2174:2453): the group title (Heading/SM) over the portal name (Body/XS/Medium)
 * with the 28 px brand "+" at the inline end; the context card (org mark 28, org Body/SM/Bold, branch Body/XS/Medium,
 * unfold-more 14; Shell/Card, radius 12); and the 36 px "انتقل إلى…" search field with ⌘K (Shell/Field, radius 10).
 */
export function ShellTreeHeader({ group }: { group: string }) {
    const { t } = useTranslation('shell');
    const { portal, shell, openSearch } = useShell();
    const { organization, branch } = shell.context;
    const mark = Array.from(organization.replace(/^ال/, ''))[0] ?? '';

    return (
        <>
            <div className="flex items-center gap-2 ps-1 pb-2">
                <div className="flex min-w-0 flex-1 flex-col">
                    <p className="truncate text-lg font-bold text-foreground">
                        {t(`groups.${portal}.${group}`)}
                    </p>
                    <p className="text-2xs font-medium text-muted-foreground">
                        {t(`portal.${portal}`)}
                    </p>
                </div>
                <button
                    type="button"
                    aria-label={t('create')}
                    onClick={() => toast.info(t('create_soon'))}
                    className="flex size-7 shrink-0 items-center justify-center rounded-md bg-primary text-primary-foreground outline-none hover:bg-primary-hover focus-visible:shadow-focus"
                >
                    <Icon icon={PlusSignIcon} size="sm" />
                </button>
            </div>
            <div className="flex items-center gap-2 rounded-lg border border-shell-card-border bg-shell-card py-2 ps-2 pe-2.5">
                <span
                    aria-hidden="true"
                    className="flex size-7 shrink-0 items-center justify-center rounded-md bg-brand-subtle text-xs font-bold text-brand-subtle-foreground"
                >
                    {mark}
                </span>
                <div className="flex min-w-0 flex-1 flex-col">
                    <p className="truncate text-xs font-bold text-foreground">
                        {organization}
                    </p>
                    {branch !== null && (
                        <p className="truncate text-2xs font-medium text-muted-foreground">
                            {branch}
                        </p>
                    )}
                </div>
                <Icon
                    icon={UnfoldMoreIcon}
                    size={14}
                    className="text-icon-secondary"
                />
            </div>
            <button
                type="button"
                onClick={openSearch}
                aria-haspopup="dialog"
                aria-label={t('search.open')}
                className="flex h-9 w-full items-center gap-2 rounded-[10px] bg-shell-field ps-2.5 pe-2 text-start outline-none focus-visible:shadow-focus"
            >
                <Icon
                    icon={Search01Icon}
                    size="sm"
                    className="text-icon-secondary"
                />
                <span className="min-w-0 flex-1 truncate text-xs text-placeholder">
                    {t(`search.placeholder.${portal}`)}
                </span>
                <Kbd className="h-auto rounded-sm border border-border bg-shell-card px-[5px] py-px text-2xs font-medium text-muted-foreground">
                    {'⌘K'}
                </Kbd>
            </button>
        </>
    );
}
