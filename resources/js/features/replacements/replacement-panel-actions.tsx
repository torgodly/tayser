import { useTranslation } from 'react-i18next';

import { Button } from '@/components/ui/button';
import { formatDate } from '@/lib/format';

import { ArrivalButton } from './arrival-button';
import { ownStock } from './replacement-summary';
import type { ReplacementDetails } from './types';

export type PanelStep =
    | 'method'
    | 'reasons'
    | 'confirm'
    | 'no_replacement'
    | 'handover';

/**
 * The panel's decision bar (MW-5.1, py12 gap10): a centred Body/SM note over full-width 52 px buttons, as the state
 * allows: «قبول للفحص» / «رفض الطلب» (off once the 2 business days passed), «وصل المنتج للفرع» (sent at once),
 * «العيب مؤكد · استبدال» / «لا يوجد عيب · رفض» (after Tayser ruled for the customer only the first), «البديل وصل ·
 * استبدال» and «تسليم البديل برمز الاستلام».
 */
export function ReplacementPanelActions({
    request,
    deadlinePassed,
    onStep,
    onBack,
}: {
    request: ReplacementDetails;
    deadlinePassed: boolean;
    onStep: (step: PanelStep) => void;
    onBack: () => void;
}) {
    const { t, i18n } = useTranslation('replacements');
    const note = (text: string) => (
        <p
            role={deadlinePassed ? 'alert' : undefined}
            className="text-center text-xs font-medium text-foreground-secondary"
        >
            {text}
        </p>
    );
    const button = (label: string, step: PanelStep, outline = false) => (
        <Button
            size="xl"
            variant={outline ? 'outline' : 'default'}
            disabled={deadlinePassed}
            onClick={() => onStep(step)}
        >
            {t(`panel.buttons.${label}`)}
        </Button>
    );
    const day = (value: string | null) =>
        formatDate(value ?? request.created_at, i18n.language, {
            day: 'numeric',
            month: 'long',
        });
    const ruled = request.arbitration_decision === 'replace';
    const replaceStep = ownStock(request) > 0 ? 'confirm' : 'no_replacement';

    switch (request.status) {
        case 'new':
            return (
                <>
                    {note(
                        t(
                            deadlinePassed
                                ? 'panel.notes.deadline_passed'
                                : 'panel.notes.decide',
                        ),
                    )}
                    {button('accept', 'method')}
                    {button('reject', 'reasons', true)}
                </>
            );
        case 'accepted_for_inspection':
            return (
                <>
                    {note(t('panel.notes.arrival'))}
                    <ArrivalButton
                        request={request.public_id}
                        onBack={onBack}
                    />
                </>
            );
        case 'inspecting':
            return (
                <>
                    {note(
                        ruled
                            ? t('panel.notes.arbitrated', {
                                  date: day(request.replace_by),
                              })
                            : t('panel.notes.inspect'),
                    )}
                    {button('confirm', replaceStep)}
                    {!ruled && button('no_defect', 'reasons', true)}
                </>
            );
        case 'no_replacement':
            return (
                <>
                    {note(
                        t('panel.notes.supplier', {
                            date: day(request.supplier_ordered_at),
                        }),
                    )}
                    {button('supplier_arrived', 'confirm')}
                </>
            );
        case 'replacement_ready':
            return (
                <>
                    {note(t('panel.notes.handover'))}
                    {button('handover', 'handover')}
                </>
            );
        default:
            return null;
    }
}
