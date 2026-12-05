import type { ReactNode } from 'react';

import { ResultDialog } from '@/components/result-dialog';
import { ResultPanel } from '@/components/result-panel';
import { SummaryList, type SummaryEntry } from '@/components/summary-list';
import type { IconProps } from '@/components/ui/icon';

/**
 * The MW-5 outcome and state windows (Figma «قبول للفحص», «لا يتوفر بديل», «خارج المدة», «انتهت المهلة», «اعتراض
 * الزبون», «تم الاستبدال»): the window's title, the 56 px icon circle with the heading (focused on open) and what
 * happened, the details box, then the stacked actions.
 */
export function ReplacementNotice({
    title,
    icon,
    tone,
    heading,
    description,
    entries,
    actions,
    onClose,
}: {
    title: string;
    icon: IconProps['icon'];
    tone: 'success' | 'warning' | 'danger' | 'info';
    heading: string;
    description: ReactNode;
    entries: SummaryEntry[];
    actions: ReactNode;
    onClose: () => void;
}) {
    return (
        <ResultDialog
            title={title}
            open
            focusStep
            onOpenChange={(open) => !open && onClose()}
            actions={actions}
        >
            <ResultPanel
                icon={icon}
                tone={tone}
                title={heading}
                description={description}
                live
            />
            <SummaryList entries={entries} />
        </ResultDialog>
    );
}
