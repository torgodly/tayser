import { Cancel01Icon } from '@hugeicons/core-free-icons';
import { cva, type VariantProps } from 'class-variance-authority';
import { useRef, type ComponentProps, type ReactNode } from 'react';
import { useTranslation } from 'react-i18next';

import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogTitle,
} from '@/components/ui/dialog';
import { Icon } from '@/components/ui/icon';
import { cn } from '@/lib/utils';

/**
 * The window's stacked actions (full-width xl buttons, the primary first). `result`: an outcome's actions, gap 10,
 * pt12 and pb34 (MW-1.2 4132:41943, MW-4.1 4159:62234). `form`: a pick-and-confirm window's actions right under the
 * body, gap 8, the window's own 24 below (MW-4.1 «تعيين سائق» 4160:66855, MW-4.3 4159:64398, MW-4.4 4160:69136).
 * `end`: no actions, only the outcome's bottom space under a pick list that sends on choosing (MW-4.2).
 */
export const resultDialogActions = cva('flex flex-col', {
    variants: {
        spacing: {
            result: 'gap-2.5 pt-3 pb-8.5',
            form: 'gap-2',
            end: 'pb-8.5',
        },
    },
    defaultVariants: { spacing: 'result' },
});

export function ResultDialogActions({
    spacing,
    className,
    ...props
}: ComponentProps<'div'> & VariantProps<typeof resultDialogActions>) {
    return (
        <div
            className={cn(resultDialogActions({ spacing }), className)}
            {...props}
        />
    );
}

type ResultDialogProps = {
    title: string;
    open: boolean;
    onOpenChange: (open: boolean) => void;
    children: ReactNode;
    /** Full-width xl buttons, the primary first. */
    actions?: ReactNode;
    /**
     * On open, focus the outcome's heading (a ResultPanel title, `data-step-focus`), else the window's title, instead of
     * the first control; `'title'` always focuses the window's title (a warning inside is read after it).
     */
    focusStep?: boolean | 'title';
    /** A destructive confirmation that states its impact: announced as an `alertdialog`. */
    alert?: boolean;
};

/**
 * The outcome window of MW-1.2 / MW-1.4 (e.g. 4132:41943): 520 wide, radius 20, p24, gap 16; a Heading/MD title
 * with the close at the inline end, the content (ResultPanel, SummaryList, a form) and stacked actions
 * (ResultDialogActions).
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
                role={alert ? 'alertdialog' : 'dialog'}
                showCloseButton={false}
                initialFocus={
                    focusStep === 'title'
                        ? () => titleRef.current ?? true
                        : focusStep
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
                    <ResultDialogActions>{actions}</ResultDialogActions>
                )}
            </DialogContent>
        </Dialog>
    );
}
