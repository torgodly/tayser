import { Link } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

import { Badge } from '@/components/ui/badge';
import { formatCount } from '@/lib/format';
import { cn } from '@/lib/utils';

/** Who the conversation is with; sets the avatar, initials, context and badge tone (518:35962 Party). */
type ConversationParty = 'bank' | 'insurance' | 'tayser';

const partyTones = {
    bank: {
        avatar: 'bg-brand-subtle text-brand-subtle-foreground',
        context: 'text-brand-subtle-foreground',
        badge: 'success',
    },
    insurance: {
        avatar: 'bg-info-subtle text-info-subtle-foreground',
        context: 'text-info-subtle-foreground',
        badge: 'info',
    },
    tayser: {
        avatar: 'bg-warning-subtle text-warning-subtle-foreground',
        context: 'text-warning-subtle-foreground',
        badge: 'warning',
    },
} as const satisfies Record<
    ConversationParty,
    { avatar: string; context: string; badge: 'success' | 'info' | 'warning' }
>;

type ConversationRowProps = {
    name: string;
    initials: string;
    /** Party tone: Bank = Success/Brand, Insurance = Info, Taysir = Warning. */
    party?: ConversationParty;
    /** Party badge copy ("فريق المصرف", "دعم تيسير"). */
    partyLabel?: string;
    /** Order or request context ("TS-10482 · سالم الورفلي"), in the party's text tone. */
    context?: string;
    lastMessage: string;
    time: string;
    unread?: number;
    active?: boolean;
    href: string;
};

/**
 * Chat Conversation (518:35962), the inbox row: p12, gap12, radius 14, centred (active on Shell/Card); a 44 px initials
 * avatar (Body/SM/Bold) and a text column (gap 3): name Body/MD/Bold with the party badge (sm subtle) at the inline end,
 * the context in Body/SM/Medium, the last message (Body/SM/Regular Text/Tertiary, one line); at the inline end the
 * time (Body/XS/Medium) over an unread pill. Avatar, initials, context and badge follow the party tone.
 */
export function ConversationRow({
    name,
    initials,
    party = 'bank',
    partyLabel,
    context,
    lastMessage,
    time,
    unread = 0,
    active = false,
    href,
}: ConversationRowProps) {
    const { t, i18n } = useTranslation('ui');
    const tone = partyTones[party];

    return (
        <Link
            href={href}
            aria-current={active ? 'true' : undefined}
            className={cn(
                'flex items-center gap-3 rounded-[14px] p-3 outline-none hover:bg-nav-hover focus-visible:shadow-focus',
                active && 'bg-shell-card hover:bg-shell-card',
            )}
        >
            <span
                aria-hidden="true"
                className={cn(
                    'flex size-11 shrink-0 items-center justify-center rounded-full text-xs font-bold',
                    tone.avatar,
                )}
            >
                {initials}
            </span>
            <span className="flex min-w-0 flex-1 flex-col gap-0.75">
                <span className="flex items-center gap-1.5">
                    <span className="min-w-0 flex-1 truncate text-sm font-bold text-foreground">
                        {name}
                    </span>
                    {partyLabel !== undefined && (
                        <Badge size="sm" tone={tone.badge}>
                            {partyLabel}
                        </Badge>
                    )}
                </span>
                {context !== undefined && (
                    <span
                        className={cn(
                            'truncate text-xs font-medium',
                            tone.context,
                        )}
                    >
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
                    <span className="rounded-[10px] bg-primary px-[7px] py-px text-2xs font-bold text-primary-foreground tabular-nums">
                        {formatCount(unread, i18n.language)}
                        <span className="sr-only">{t('chat.unread')}</span>
                    </span>
                )}
            </span>
        </Link>
    );
}
