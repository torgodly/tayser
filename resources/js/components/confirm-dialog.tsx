import { Alert02Icon, InformationCircleIcon } from '@hugeicons/core-free-icons';
import { useId, useState, type FormEvent, type ReactElement } from 'react';

import {
    AlertDialog,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogTitle,
    AlertDialogTrigger,
} from '@/components/ui/alert-dialog';
import { Button } from '@/components/ui/button';
import {
    DialogBody,
    DialogFooter,
    DialogHeader,
    DialogMedia,
    DialogText,
} from '@/components/ui/dialog';
import { Field, FieldError, FieldLabel } from '@/components/ui/field';
import { Icon } from '@/components/ui/icon';
import { Textarea } from '@/components/ui/textarea';

/** A required reason (rejections, suspensions): label, the minimum length and the message shown when it is too short. */
export type ConfirmReason = {
    label: string;
    minLength: number;
    error: string;
    placeholder?: string;
};

type ConfirmDialogProps = {
    title: string;
    description: string;
    confirmLabel: string;
    cancelLabel: string;
    tone?: 'brand' | 'danger';
    reason?: ConfirmReason;
    processing?: boolean;
    onConfirm: (reason: string | null) => void;
    trigger?: ReactElement;
    open?: boolean;
    onOpenChange?: (open: boolean) => void;
    /** A failure of the confirmed action (shown in the dialog, announced), e.g. a request that did not go through. */
    error?: string | null;
    /** Where focus goes when the dialog closes (default: back to the trigger). */
    finalFocus?: () => HTMLElement | null;
};

/**
 * Confirm / Destructive dialog presets (319:346) as an `alertdialog` with focus on the safe action: a 44 px tone circle,
 * Heading/SM title, Body/MD description and the result-stating action first. With `reason`, a required textarea must
 * reach `minLength` characters before the action runs (rejections, suspensions); the reason is passed to `onConfirm`.
 */
export function ConfirmDialog({
    title,
    description,
    confirmLabel,
    cancelLabel,
    tone = 'brand',
    reason,
    processing = false,
    onConfirm,
    trigger,
    open,
    onOpenChange,
    error = null,
    finalFocus,
}: ConfirmDialogProps) {
    const reasonId = useId();
    const [text, setText] = useState('');
    const [attempted, setAttempted] = useState(false);
    const tooShort =
        reason !== undefined && text.trim().length < reason.minLength;

    const submit = (event: FormEvent) => {
        event.preventDefault();
        setAttempted(true);

        if (!tooShort) {
            onConfirm(reason === undefined ? null : text.trim());
        }
    };

    return (
        <AlertDialog
            open={open}
            onOpenChange={(next) => {
                if (!next) {
                    setText('');
                    setAttempted(false);
                }
                onOpenChange?.(next);
            }}
        >
            {trigger !== undefined && <AlertDialogTrigger render={trigger} />}
            <AlertDialogContent
                finalFocus={
                    finalFocus === undefined ? undefined : () => finalFocus()
                }
            >
                <form onSubmit={submit} noValidate>
                    <DialogHeader>
                        <DialogMedia tone={tone}>
                            <Icon
                                icon={
                                    tone === 'danger'
                                        ? Alert02Icon
                                        : InformationCircleIcon
                                }
                            />
                        </DialogMedia>
                        <DialogText>
                            <AlertDialogTitle>{title}</AlertDialogTitle>
                            <AlertDialogDescription>
                                {description}
                            </AlertDialogDescription>
                        </DialogText>
                    </DialogHeader>
                    {reason !== undefined && (
                        <DialogBody>
                            <Field invalid={attempted && tooShort} required>
                                <FieldLabel htmlFor={reasonId}>
                                    {reason.label}
                                </FieldLabel>
                                <Textarea
                                    id={reasonId}
                                    value={text}
                                    placeholder={reason.placeholder}
                                    onChange={(event) =>
                                        setText(event.currentTarget.value)
                                    }
                                />
                                {attempted && tooShort && (
                                    <FieldError>{reason.error}</FieldError>
                                )}
                            </Field>
                        </DialogBody>
                    )}
                    {error !== null && (
                        <DialogBody>
                            <p
                                role="alert"
                                className="text-xs text-destructive-subtle-foreground"
                            >
                                {error}
                            </p>
                        </DialogBody>
                    )}
                    <DialogFooter>
                        <Button
                            type="submit"
                            variant={
                                tone === 'danger' ? 'destructive' : 'default'
                            }
                            loading={processing}
                        >
                            {confirmLabel}
                        </Button>
                        <AlertDialogCancel variant="secondary">
                            {cancelLabel}
                        </AlertDialogCancel>
                    </DialogFooter>
                </form>
            </AlertDialogContent>
        </AlertDialog>
    );
}
