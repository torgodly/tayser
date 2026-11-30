import { Cancel01Icon } from '@hugeicons/core-free-icons';
import { useRef, type ReactNode } from 'react';
import { useTranslation } from 'react-i18next';

import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogTitle,
} from '@/components/ui/dialog';
import { Icon } from '@/components/ui/icon';

type ResultDialogProps = {
    title: string;
    open: boolean;
    onOpenChange: (open: boolean) => void;
    children: ReactNode;
    /** Full-width xl buttons, the primary first. */
    actions?: ReactNode;
    /** On open, focus the outcome's heading (a ResultPanel title, `data-step-focus`), else the window's title, instead of the first control. */
    focusStep?: boolean;
    /** A destructive confirmation that states its impact: announced as an `alertdialog`. */
    alert?: boolean;
};

/**
 * The outcome window of MW-1.2 / MW-1.4 (e.g. 4132:41943): 520 wide, radius 20, p24, gap 16; a Heading/MD title
 * with the close at the inline end, the content (ResultPanel, SummaryList, a form) and stacked actions (gap 10,
 * pt12, pb34).
 */
export function ResultDialog({
    title,
    open,
    onOpenChange,
    children,
    actions,
    focusStep = false,
    alert = false,
}: ResultDialogProps) {
    const { t } = useTranslation('ui');
    const titleRef = useRef<HTMLHeadingElement>(null);

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent
                role={alert ? 'alertdialog' : undefined}
                showCloseButton={false}
                initialFocus={
                    focusStep
                        ? () =>
                              document.querySelector<HTMLElement>(
                                  '[data-slot=dialog-content] [data-step-focus]',
                              ) ??
                              titleRef.current ??
                              true
                        : undefined
                }
                className="max-w-130 gap-4 overflow-y-auto rounded-2xl p-6"
            >
                <div className="flex items-center justify-between gap-3">
                    <DialogTitle
                        ref={titleRef}
                        tabIndex={-1}
                        className="text-xl outline-none"
                    >
                        {title}
                    </DialogTitle>
                    <DialogClose
                        render={
                            <Button
                                variant="ghost"
                                size="icon-sm"
                                aria-label={t('close')}
                            />
                        }
                    >
                        <Icon icon={Cancel01Icon} size={18} />
                    </DialogClose>
                </div>
                {children}
                {actions !== undefined && (
                    <div className="flex flex-col gap-2.5 pt-3 pb-8.5">
                        {actions}
                    </div>
                )}
            </DialogContent>
        </Dialog>
    );
}
