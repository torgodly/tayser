import { ConfirmDialog } from './confirm-dialog';
import { DisputedDialog } from './disputed-dialog';
import { HandoverDialog } from './handover-dialog';
import { MethodDialog } from './method-dialog';
import { NoReplacementDialog } from './no-replacement-dialog';
import { OutcomeDialog } from './outcome-dialog';
import { ReasonsDialog } from './reasons-dialog';
import { RejectDialog } from './reject-dialog';
import { EscalatedDialog, OutOfWindowDialog } from './state-dialogs';
import type { RejectionReason, ReplacementDetails } from './types';
import type { ReplacementFlow, StepName } from './use-replacement-flow';
import { WarrantyDialog } from './warranty-dialog';

/** The states shown as a window instead of the panel when a request is opened (MW-5.4). */
export const WINDOWED_STATES = ['out_of_window', 'escalated', 'disputed'];

/**
 * Every window of MW-5.2 – MW-5.4 over the page: the outcome of the last decision, the step of the decision in
 * progress for the open request, or, for an out-of-window, escalated or disputed request, its own window.
 */
export function ReplacementDialogs({
    request,
    flow,
    onDone,
}: {
    request: ReplacementDetails | null;
    flow: ReplacementFlow;
    onDone: (publicId?: string) => void;
}) {
    const { step, setStep, result } = flow;

    if (
        request === null ||
        (result !== null && result.request !== request.public_id)
    ) {
        return null;
    }

    const id = request.public_id;
    const done = () => onDone(id);
    const go = (
        name: StepName,
        extra: { reason?: RejectionReason; branch?: string } = {},
    ) => setStep({ name, request: id, ...extra });
    const back = () => setStep(null);

    if (result !== null) {
        return result.kind === 'arrived' ||
            result.kind === 'evidence' ? null : (
            <OutcomeDialog
                kind={result.kind}
                request={request}
                onClose={() => {
                    flow.dismissResult();
                    done();
                }}
            />
        );
    }

    if (step === null || step.request !== id) {
        switch (request.status) {
            case 'out_of_window':
                return (
                    <OutOfWindowDialog
                        request={request}
                        onGoodwill={() => go('method')}
                        onWarranty={() => go('warranty')}
                        onClose={done}
                    />
                );
            case 'escalated':
                return <EscalatedDialog request={request} onClose={done} />;
            case 'disputed':
                return <DisputedDialog request={request} onClose={done} />;
            default:
                return null;
        }
    }

    switch (step.name) {
        case 'method':
            return (
                <MethodDialog request={request} onClose={back} onBack={done} />
            );
        case 'warranty':
            return (
                <WarrantyDialog
                    request={request}
                    onBack={back}
                    onClose={done}
                />
            );
        case 'reasons':
            return (
                <ReasonsDialog
                    request={request}
                    chosen={step.reason}
                    onPick={(reason) => go('reject', { reason })}
                    onClose={back}
                />
            );
        case 'reject':
            return (
                <RejectDialog
                    request={request}
                    reason={step.reason ?? 'other'}
                    onBack={() => go('reasons', { reason: step.reason })}
                    onClose={back}
                />
            );
        case 'confirm':
            return (
                <ConfirmDialog
                    request={request}
                    branch={step.branch}
                    onBack={back}
                    onClose={back}
                />
            );
        case 'no_replacement':
            return (
                <NoReplacementDialog
                    request={request}
                    onTransfer={(branch) => go('confirm', { branch })}
                    onClose={back}
                />
            );
        default:
            return (
                <HandoverDialog
                    request={request}
                    onBack={back}
                    onClose={back}
                />
            );
    }
}
