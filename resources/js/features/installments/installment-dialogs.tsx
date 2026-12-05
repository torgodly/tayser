import { AwaitingDialog } from './awaiting-dialog';
import { FailureDialog } from './failure-dialog';
import type { AwaitingBank, InstallmentRow } from './types';

export type InstallmentDialog =
    | { step: 'failure'; row: InstallmentRow }
    | { step: 'awaiting' };

/** The MW-6.4 windows over the list: a failed deduction, or the bank still recording its results. */
export function InstallmentDialogs({
    dialog,
    awaiting,
    onClose,
    onPlan,
}: {
    dialog: InstallmentDialog | null;
    awaiting: AwaitingBank[];
    onClose: () => void;
    onPlan: (row: InstallmentRow) => void;
}) {
    if (dialog?.step === 'failure') {
        return (
            <FailureDialog
                row={dialog.row}
                onClose={onClose}
                onPlan={() => onPlan(dialog.row)}
            />
        );
    }

    if (dialog?.step === 'awaiting') {
        return <AwaitingDialog banks={awaiting} onClose={onClose} />;
    }

    return null;
}
