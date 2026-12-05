import { useTranslation } from 'react-i18next';

import { ResultDialog } from '@/components/result-dialog';

import { ChoiceList } from './choice-list';
import type { RejectionReason, ReplacementDetails } from './types';

/**
 * «لماذا ترفض الاستبدال؟» (MW-5.2 «سبب الرفض»): Figma's reasons in its order, each one step to its confirmation; «تجاوز
 * مدة 7 أيام» only before the inspection. The chosen reason (Figma's first, or the one chosen before going back) is
 * selected.
 */
export function ReasonsDialog({
    request,
    chosen,
    onPick,
    onClose,
}: {
    request: ReplacementDetails;
    chosen: RejectionReason | undefined;
    onPick: (reason: RejectionReason) => void;
    onClose: () => void;
}) {
    const { t } = useTranslation('replacements');
    const reasons: RejectionReason[] = [
        'no_defect_found',
        'misuse_damage',
        'incomplete_or_altered',
        ...(request.status === 'inspecting'
            ? []
            : (['window_exceeded'] as const)),
        'other',
    ];

    return (
        <ResultDialog
            title={t('reasons.title')}
            open
            focusStep
            onOpenChange={(open) => !open && onClose()}
        >
            <ChoiceList
                choices={reasons.map((reason) => ({
                    value: reason,
                    label: t(`reasons.${reason}`),
                }))}
                chosen={chosen ?? reasons[0]}
                onPick={onPick}
            />
        </ResultDialog>
    );
}
