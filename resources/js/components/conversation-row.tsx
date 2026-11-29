import { Link } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

import { Badge } from '@/components/ui/badge';
import { formatNumber } from '@/lib/format';
import { cn } from '@/lib/utils';

type ConversationRowProps = {
    name: string;
    initials: string;
    /** Party badge ("فريق المصرف", "تيسير"). */
    party?: string;
    /** Order or request context ("TS-10482 · سالم الورفلي"), Text/Brand. */
    context?: string;
    lastMessage: string;
    time: string;
    unread?: number;
    active?: boolean;
    href: string;
};

/**
 * Chat Conversation (518:35962), the inbox row: p12, gap12, radius 14 (active on Shell/Card); a 44 px initials avatar,
 * name Body/MD/Bold with a party badge (sm subtle), the context in Body/SM/Medium Text/Brand, the last message
 * (Body/SM/Regular Text/Tertiary, one line), and at the inline end the time (Body/XS/Medium) over an unread pill.
 */
export function ConversationRow({
    name,
    initials,
    party,
    context,
    lastMessage,
    time,
    unread = 0,
    active = false,
    href,
}: ConversationRowProps) {
    const { t, i18n } = useTranslation('ui');

    return (
        <Link
            href={href}
            aria-current={active ? 'true' : undefined}
            className={cn(
                'flex items-start gap-3 rounded-[14px] p-3 outline-none hover:bg-nav-hover focus-visible:shadow-focus',
                active && 'bg-shell-card hover:bg-shell-card',
            )}
        >
            <span
                aria-hidden="true"
                className="flex size-11 shrink-0 items-center justify-center rounded-full bg-brand-subtle text-sm font-bold text-brand-subtle-foreground"
            >
                {initials}
            </span>
            <span className="flex min-w-0 flex-1 flex-col gap-0.5">
                <span className="flex items-center gap-1.5">
                    <span className="truncate text-sm font-bold text-foreground">
                        {name}
                    </span>
                    {party !== undefined && (
                        <Badge size="sm" tone="success">
                            {party}
                        </Badge>
                    )}
                </span>
                {context !== undefined && (
                    <span className="truncate text-xs font-medium text-brand-subtle-foreground">
                        {context}
                    </span>
                )}
                <span className="truncate text-xs text-muted-foreground">
                    {lastMessage}
                </span>
            </span>
            <span className="flex shrink-0 flex-col items-end gap-1.5">
                <span className="text-2xs font-medium text-muted-foreground">
                    {time}
                </span>
                {unread > 0 && (
                    <span className="rounded-[10px] bg-primary px-[7px] text-2xs font-bold text-primary-foreground tabular-nums">
                        {formatNumber(unread, i18n.language)}
                        <span className="sr-only">{t('chat.unread')}</span>
                    </span>
                )}
            </span>
        </Link>
    );
}
