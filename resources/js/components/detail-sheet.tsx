import { Cancel01Icon } from '@hugeicons/core-free-icons';
import {
    useRef,
    type ReactElement,
    type ReactNode,
    type RefObject,
} from 'react';
import { useTranslation } from 'react-i18next';

import {
    Sheet,
    SheetBody,
    SheetClose,
    SheetContent,
    SheetDescription,
    SheetFooter,
    SheetTitle,
    SheetTrigger,
} from '@/components/ui/sheet';
import { Button } from '@/components/ui/button';
import { Icon } from '@/components/ui/icon';

type DetailSheetProps = {
    title: string;
    subtitle?: string;
    /** Status badge or other chips under the header. */
    badges?: ReactNode;
    children: ReactNode;
    /** Footer actions, the primary first (inline start). */
    actions?: ReactNode;
    trigger?: ReactElement;
    open?: boolean;
    onOpenChange?: (open: boolean) => void;
    /** Widens the panel where a frame draws it wider (MW-2.1 «تعديل منتج» is 560). */
    className?: string;
    /**
     * `flow`: a step of a task flow (MW-1.2 sale, MW-1.3 notifications, «شرح الصفحة»): no line under the header, p24,
     * Heading/MD 20/30 title, 18 px close. `detail` (default): a record's details.
     */
    variant?: 'detail' | 'flow';
    /** Small brand line above the title («شرح الصفحة»). */
    eyebrow?: string;
    /** On open, focus the step's heading (`data-step-focus`, e.g. a ResultPanel title) or else the title, not the first control. */
    focusTitle?: boolean;
    /** Where focus returns on close (default: the element that opened it). */
    finalFocus?: RefObject<HTMLElement | null>;
    /** A decision bar drawn without the line above it (MW-3.1 4148:54423: py12, gap10, stacked buttons). */
    footerClassName?: string;
};

/**
 * The side panel for a row's details (Drawer 319:347 with Overlay Header · Shell 483:90): 480 wide at the inline end;
 * header pt20, pb18, px24, gap12, Heading/SM title over a Body/SM/Regular Text/Tertiary subtitle and a 32 px ghost close;
 * a scrolling body of DetailSections; footer actions on a Border/Subtle line.
 */
export function DetailSheet({
    title,
    subtitle,
    badges,
    children,
    actions,
    trigger,
    open,
    onOpenChange,
    className,
    variant = 'detail',
    eyebrow,
    focusTitle = false,
    finalFocus,
    footerClassName,
}: DetailSheetProps) {
    const { t } = useTranslation('ui');
    const titleRef = useRef<HTMLHeadingElement>(null);
    const flow = variant === 'flow';

    return (
        <Sheet open={open} onOpenChange={onOpenChange}>
            {trigger !== undefined && <SheetTrigger render={trigger} />}
            <SheetContent
                showCloseButton={false}
                className={className}
                initialFocus={
                    focusTitle
                        ? () =>
                              document.querySelector<HTMLElement>(
                                  '[data-slot=sheet-content] [data-step-focus]',
                              ) ?? titleRef.current
                        : undefined
                }
                finalFocus={finalFocus}
            >
                <div
                    className={
                        flow
                            ? 'flex items-start gap-3 px-6 pt-6'
                            : 'flex items-start gap-3 border-b border-border-subtle px-6 pt-5 pb-4.5'
                    }
                >
                    <div className="flex min-w-0 flex-1 flex-col gap-1">
                        {eyebrow !== undefined && (
                            <p className="text-xs font-medium text-brand-subtle-foreground">
                                {eyebrow}
                            </p>
                        )}
                        <SheetTitle
                            ref={titleRef}
                            tabIndex={-1}
                            className={
                                flow ? 'text-xl outline-none' : 'outline-none'
                            }
                        >
                            {title}
                        </SheetTitle>
                        {subtitle !== undefined && (
                            <SheetDescription className="text-xs text-muted-foreground">
                                {subtitle}
                            </SheetDescription>
                        )}
                    </div>
                    <SheetClose
                        render={
                            <Button
                                variant="ghost"
                                size="icon-sm"
                                aria-label={t('close')}
                            />
                        }
                    >
                        <Icon icon={Cancel01Icon} size={flow ? 18 : 'sm'} />
                    </SheetClose>
                </div>
                <SheetBody>
                    {badges !== undefined && (
                        <div className="flex flex-wrap items-center gap-2">
                            {badges}
                        </div>
                    )}
                    {children}
                </SheetBody>
                {actions !== undefined && (
                    <SheetFooter className={footerClassName}>
                        {actions}
                    </SheetFooter>
                )}
            </SheetContent>
        </Sheet>
    );
}

/** A titled group of detail rows inside a DetailSheet (or a Detail Card, 2113:173). */
export function DetailSection({
    title,
    children,
}: {
    title?: string;
    children: ReactNode;
}) {
    return (
        <section className="flex flex-col">
            {title !== undefined && (
                <h3 className="pb-1 text-sm font-bold text-foreground">
                    {title}
                </h3>
            )}
            <dl className="flex flex-col">{children}</dl>
        </section>
    );
}

/** Detail Row (2113:172): py10, Border/Subtle below; label Body/MD/Regular Text/Secondary, value Body/MD/Medium at the end. */
export function DetailRow({
    label,
    children,
}: {
    label: string;
    children: ReactNode;
}) {
    return (
        <div className="flex items-center justify-between gap-4 border-b border-border-subtle py-2.5 text-sm">
            <dt className="text-foreground-secondary">{label}</dt>
            <dd className="text-end font-medium text-foreground">{children}</dd>
        </div>
    );
}
