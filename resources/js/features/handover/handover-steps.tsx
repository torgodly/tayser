import { HandoverCamera } from './handover-camera';
import { HandoverCameraUnavailable } from './handover-camera-unavailable';
import { HandoverEntry } from './handover-entry';
import { HandoverOrderStep } from './handover-order-step';
import { HandoverRefusalStep } from './handover-refusal-step';
import type { useHandover } from './use-handover';

/** The body of the MW-1.4 window for the current step of `useHandover`. */
export function HandoverSteps({
    handover,
    codeLength,
    onClose,
}: {
    handover: ReturnType<typeof useHandover>;
    codeLength: number;
    onClose: () => void;
}) {
    const { step } = handover;

    switch (step.name) {
        case 'entry':
            return (
                <HandoverEntry
                    code={handover.code}
                    length={codeLength}
                    error={handover.error ?? step.error}
                    processing={handover.processing}
                    onChange={handover.setCode}
                    onSubmit={handover.preview}
                    onScan={handover.scan}
                />
            );
        case 'camera':
            return (
                <HandoverCamera
                    length={codeLength}
                    onCode={handover.scanned}
                    onUnavailable={handover.cameraUnavailable}
                    onManual={handover.restart}
                />
            );
        case 'camera_unavailable':
            return (
                <HandoverCameraUnavailable
                    length={codeLength}
                    onRetry={handover.scan}
                    onManual={handover.restart}
                />
            );
        case 'preview':
        case 'done':
            return (
                <HandoverOrderStep
                    order={step.order}
                    done={step.name === 'done'}
                    processing={handover.processing}
                    onComplete={handover.complete}
                    onClose={onClose}
                />
            );
        case 'refused':
            return (
                <HandoverRefusalStep
                    refusal={step.refusal}
                    processing={handover.processing}
                    onRetry={handover.restart}
                    onScan={handover.scan}
                    onTransfer={handover.transfer}
                    onClose={onClose}
                />
            );
    }
}
