import { Tick02Icon } from '@hugeicons/core-free-icons';
import { useTranslation } from 'react-i18next';

import { ResultDialog } from '@/components/result-dialog';
import { Icon } from '@/components/ui/icon';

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
            <ul className="flex min-h-90.5 flex-col gap-0.5">
                {choices.map((choice) => (
                    <li key={choice}>
                        <button
                            type="button"
                            aria-pressed={chosen === choice}
                            onClick={() => onPick(choice)}
                            className="flex h-12 w-full items-center gap-3 rounded-lg px-4 text-start text-sm font-medium text-foreground outline-none hover:bg-hover focus-visible:shadow-focus aria-pressed:bg-brand-subtle aria-pressed:text-brand-subtle-foreground aria-pressed:hover:bg-brand-subtle"
                        >
                            <span className="flex-1">
                                {t(`reasons.${choice}`)}
                            </span>
                            {chosen === choice && (
                                <Icon icon={Tick02Icon} size="sm" />
                            )}
                        </button>
                    </li>
                ))}
            </ul>
        </ResultDialog>
    );
}
