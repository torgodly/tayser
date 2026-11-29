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
 * Text/On-Brand, at the inline end (left in RTL); Them: Background/Muted with the sender (Body/SM/Bold), at the inline
 * start. Optional file row (radius 10) and a meta line: time Body/XS/Medium and, for my messages, a read tick.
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
                        : 'rounded-es-xs bg-muted text-foreground',
                )}
            >
                {sender !== undefined && !mine && (
                    <p className="text-xs font-bold">{sender}</p>
                )}
                <p className="text-sm whitespace-pre-line">{message}</p>
                {attachment !== undefined && (
                    <a
                        href={attachment.href}
                        download
                        className={cn(
                            'flex items-center gap-2 rounded-[10px] p-2 outline-none focus-visible:shadow-focus',
                            mine ? 'bg-primary-hover' : 'bg-surface',
                        )}
                    >
                        <Icon icon={File02Icon} size="md" />
                        <span className="flex min-w-0 flex-1 flex-col">
                            <span className="truncate text-xs font-bold">
                                {attachment.name}
                            </span>
                            <span className="text-2xs font-medium opacity-80">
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
                        mine ? 'opacity-80' : 'text-muted-foreground',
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
