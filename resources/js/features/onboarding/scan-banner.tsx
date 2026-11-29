import { ScanIcon } from '@hugeicons/core-free-icons';

import { Icon } from '@/components/ui/icon';
import { FilePickButton } from '@/features/onboarding/file-pick-button';

type ScanBannerProps = {
    /** What the banner says: filled in from the photo, or the prompt to take one. */
    message: string;
    actionLabel: string;
    onPick: (file: File) => void;
    loading?: boolean;
};

/**
 * The step's reading banner (MW-0.4 «AI banner» 4106:18688): Background/Brand-Subtle, px12 py10, radius 12, gap 8; the
 * 18 px scan icon and the message (Body/SM/Medium, Text/Brand) with «أعد التصوير» at the end.
 */
export function ScanBanner({
    message,
    actionLabel,
    onPick,
    loading = false,
}: ScanBannerProps) {
    return (
        <div className="flex w-full items-center gap-2 rounded-lg bg-brand-subtle px-3 py-2.5 text-xs font-medium text-brand-subtle-foreground">
            <Icon icon={ScanIcon} size={18} />
            <p className="flex-1">{message}</p>
            <FilePickButton
                onPick={onPick}
                loading={loading}
                className="h-auto text-xs"
            >
                {actionLabel}
            </FilePickButton>
        </div>
    );
}
