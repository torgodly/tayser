import {
    Download04Icon,
    File02Icon,
    Tick02Icon,
} from '@hugeicons/core-free-icons';
import { useTranslation } from 'react-i18next';

import { Icon } from '@/components/ui/icon';
import { cn } from '@/lib/utils';

type ChatBubbleProps = {
    side: 'me' | 'them';
    message: string;
    time: string;
    sender?: string;
    read?: boolean;
    attachment?: { name: string; size: string; href: string };
};

/**
 * Chat Bubble (518:35871): max 420 wide, pt10, pb8, px14, gap4, radius 16 with a 4 px tail corner. Me: Background/Brand,
 * Text/On-Brand (sender, text and time at 100 %), at the inline end (left in RTL); Them: Component/Shell/Card with a 1 px
 * Shell/Card-Border, sender Text/Brand, at the inline start. Optional sender (Body/SM/Bold) on both sides, a file row
 * (518:35842/35859: radius 10, px10 py8, gap10, file icon 16, download 22; Them on Background/Subtle) and a meta line:
 * time Body/XS/Medium (Them Text/Tertiary) and, for my messages, a read tick.
 */
export function ChatBubble({
    side,
    message,
    time,
    sender,
    read = false,
    attachment,
}: ChatBubbleProps) {
    const { t } = useTranslation('ui');
    const mine = side === 'me';

    return (
        <div
            className={cn(
                'flex w-full',
                mine ? 'justify-end' : 'justify-start',
            )}
        >
            <div
                data-slot="chat-bubble"
                className={cn(
                    'flex max-w-105 min-w-0 flex-col gap-1 rounded-xl px-3.5 pt-2.5 pb-2',
                    mine
                        ? 'rounded-ee-xs bg-primary text-primary-foreground'
                        : 'rounded-es-xs border border-shell-card-border bg-shell-card text-foreground',
                )}
            >
                {sender !== undefined && (
                    <p
                        className={cn(
                            'text-xs font-bold',
                            !mine && 'text-brand-subtle-foreground',
                        )}
                    >
                        {sender}
                    </p>
                )}
                <p className="text-sm whitespace-pre-line">{message}</p>
                {attachment !== undefined && (
                    <a
                        href={attachment.href}
                        download
                        className={cn(
                            'flex items-center gap-2.5 rounded-[10px] px-2.5 py-2 outline-none focus-visible:shadow-focus',
                            mine ? 'bg-primary-hover' : 'bg-subtle',
                        )}
                    >
                        <Icon icon={File02Icon} size="sm" />
                        <span className="flex min-w-0 flex-1 flex-col">
                            <span className="truncate text-xs font-bold">
                                {attachment.name}
                            </span>
                            <span
                                className={cn(
                                    'text-2xs font-medium',
                                    !mine && 'text-muted-foreground',
                                )}
                            >
                                {attachment.size}
                            </span>
                        </span>
                        <Icon icon={Download04Icon} className="size-5.5" />
                        <span className="sr-only">
                            {t('chat.download', { name: attachment.name })}
                        </span>
                    </a>
                )}
                <p
                    className={cn(
                        'flex items-center gap-1 text-2xs font-medium',
                        !mine && 'text-muted-foreground',
                    )}
                >
                    <span>{time}</span>
                    {mine && read && (
                        <>
                            <Icon icon={Tick02Icon} size={14} />
                            <span className="sr-only">{t('chat.read')}</span>
                        </>
                    )}
                </p>
            </div>
        </div>
    );
}
