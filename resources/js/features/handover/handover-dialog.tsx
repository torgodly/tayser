import { useEffect, useRef } from 'react';
import { useTranslation } from 'react-i18next';

import { ResultDialog } from '@/components/result-dialog';

import { HandoverSteps } from './handover-steps';
import { useHandover } from './use-handover';

type HandoverDialogProps = {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    /** Digits of the pickup code (operations setting `pickup_code_length`). */
    codeLength: number;
};

const titles = {
    done: 'handover:done_title',
    camera_unavailable: 'handover:camera.title',
} as const;

/**
 * The global «سلّم برمز الاستلام» window (MW-1.4), opened from the shell's «إنشاء جديد» on any page: entry (typed,
 * read by a barcode reader, or scanned by the camera) → the order to check → handed over, or a refusal. After every
 * step change focus moves to the step's heading (or its first control) and the step is announced politely. Closing
 * resets it.
 */
export function HandoverDialog({
    open,
    onOpenChange,
    codeLength,
}: HandoverDialogProps) {
    const { t } = useTranslation(['shell', 'handover']);
    const handover = useHandover(t('handover:entry.network_error'));
    const { step } = handover;
    const stepRef = useRef<HTMLDivElement>(null);
    const notReady =
        step.name === 'refused' && step.refusal.reason === 'not_handoverable';
    const title = t(
        notReady
            ? 'handover:not_handoverable.title'
            : step.name in titles
              ? titles[step.name as keyof typeof titles]
              : 'handover:title',
    );
    const close = () => {
        onOpenChange(false);
        handover.restart();
    };

    useEffect(() => {
        const container = stepRef.current;

        if (container === null || step.name === 'entry') {
            return;
        }

        const target =
            container.querySelector<HTMLElement>('[data-step-focus]') ??
            container.querySelector<HTMLElement>(
                'button:not([disabled]), a[href], input',
            );
        // After the dialog's own focus guard, which reacts to the step's button leaving the page (one frame) and, when
        // the camera is refused at once, to the camera step leaving right after it opened (the next frame).
        let frame = window.requestAnimationFrame(() => {
            frame = window.requestAnimationFrame(() => target?.focus());
        });

        return () => window.cancelAnimationFrame(frame);
    }, [step]);

    return (
        <ResultDialog
            title={title}
            open={open}
            onOpenChange={(next) => (next ? onOpenChange(true) : close())}
        >
            <div
                ref={stepRef}
                aria-live="polite"
                className="flex flex-col gap-4"
            >
                <HandoverSteps
                    handover={handover}
                    codeLength={codeLength}
                    onClose={close}
                />
            </div>
        </ResultDialog>
    );
}
