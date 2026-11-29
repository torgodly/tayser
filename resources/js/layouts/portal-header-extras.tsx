import { Link, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { useTranslation } from 'react-i18next';

import { buttonVariants } from '@/components/ui/button';
import { Skeleton } from '@/components/ui/skeleton';
import { formatCount } from '@/lib/format';

type PortalHeaderExtrasProps = {
    /** Nav item the counter opens (the portal's task list). */
    needsActionItem: string;
    /** The filter that shows only the items needing action (merchant orders: `status=new`). */
    needsActionQuery?: Record<string, string>;
    /** Merchant only: the nav item whose permission the handover needs, and the handover window's trigger. */
    handoverItem?: string;
    handover?: ReactNode;
};

/**
 * The global header actions (merchant-web.md §2 "Global top bar"): the "تحتاج إجراء · N" counter (a skeleton while
 * the deferred count loads, «· 0» once loaded, «99+» above 99) linking to the filtered task list and, for merchants,
 * the primary «سلّم برمز الاستلام» window (MW-1.4). Hidden when the user cannot open their target page.
 */
export function PortalHeaderExtras({
    needsActionItem,
    needsActionQuery,
    handoverItem,
    handover = null,
}: PortalHeaderExtrasProps) {
    const { t, i18n } = useTranslation('shell');
    const { shell, shell_counts: counts } = usePage().props;
    const items =
        shell?.navigation.groups.flatMap((group) => group.items) ?? [];
    const needsAction = items.find((item) => item.key === needsActionItem);
    const canHandOver = items.some((item) => item.key === handoverItem);
    const count = counts?.needs_action;
    const query =
        needsActionQuery === undefined
            ? ''
            : `?${new URLSearchParams(needsActionQuery).toString()}`;

    return (
        <>
            {needsAction !== undefined && (
                <Link
                    href={`${needsAction.href}${query}`}
                    className={buttonVariants({ variant: 'tinted' })}
                >
                    {count === undefined || count === null ? (
                        <>
                            <span aria-hidden="true">{t('needs_action')}</span>
                            <Skeleton
                                aria-hidden="true"
                                className="h-3 w-4 rounded-xs"
                            />
                            <span className="sr-only">
                                {t('needs_action_loading')}
                            </span>
                        </>
                    ) : (
                        t('needs_action_count', {
                            count: formatCount(count, i18n.language),
                        })
                    )}
                </Link>
            )}
            {canHandOver && handover}
        </>
    );
}
