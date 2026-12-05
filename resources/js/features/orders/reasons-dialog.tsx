import { useTranslation } from 'react-i18next';

import { ChoiceList } from '@/components/choice-list';
import { ResultDialog } from '@/components/result-dialog';

import type { RejectionReason } from './types';

export type ReasonChoice = RejectionReason | 'partial';

/**
 * «لماذا ترفض الطلب؟» (MW-3.2 «سبب الرفض» 4148:57669): Figma's reasons in its order, each one step to its
 * confirmation; «أرفض منتجاً واحداً فقط (رفض جزئي)» (orders of two or more products) opens the partial rejection.
 * The chosen reason (Figma's first, or the one chosen before going back from its confirmation) shows Brand/Subtle
 * with a check; the list keeps the window at 458.
 */
export function ReasonsDialog({
    partial,
    chosen,
    onPick,
    onClose,
}: {
    partial: boolean;
    chosen: ReasonChoice;
    onPick: (reason: ReasonChoice) => void;
    onClose: () => void;
}) {
    const { t } = useTranslation('orders');
    const choices: ReasonChoice[] = [
        'out_of_stock',
        'no_delivery_area',
        'defective',
        ...(partial ? (['partial'] as const) : []),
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
                className="min-h-90.5"
                choices={choices.map((choice) => ({
                    value: choice,
                    label: t(`reasons.${choice}`),
                }))}
                chosen={chosen}
                onChoose={onPick}
            />
        </ResultDialog>
    );
}
