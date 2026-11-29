import { Cancel01Icon } from '@hugeicons/core-free-icons';
import type { ReactElement, ReactNode } from 'react';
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
}: DetailSheetProps) {
    const { t } = useTranslation('ui');

    return (
        <Sheet open={open} onOpenChange={onOpenChange}>
            {trigger !== undefined && <SheetTrigger render={trigger} />}
            <SheetContent showCloseButton={false} className={className}>
                <div className="flex items-start gap-3 border-b border-border-subtle px-6 pt-5 pb-4.5">
                    <div className="flex min-w-0 flex-1 flex-col gap-1">
                        <SheetTitle>{title}</SheetTitle>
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
                        <Icon icon={Cancel01Icon} size="sm" />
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
                {actions !== undefined && <SheetFooter>{actions}</SheetFooter>}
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
