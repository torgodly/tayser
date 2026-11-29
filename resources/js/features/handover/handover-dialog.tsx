import { QrCodeIcon } from '@hugeicons/core-free-icons';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';

import { ResultDialog } from '@/components/result-dialog';
import { Button } from '@/components/ui/button';
import { Icon } from '@/components/ui/icon';

import { HandoverEntry } from './handover-entry';
import { HandoverOrderStep } from './handover-order-step';
import { HandoverRefusalStep } from './handover-refusal-step';
import { useHandover } from './use-handover';

/**
 * The global «سلّم برمز الاستلام» (MW-1.4): the header's primary button opens the pickup-code window from any page;
 * the window walks entry → the order to check → handed over, or a refusal. Closing resets it.
 */
export function HandoverDialog() {
    const { t } = useTranslation(['shell', 'handover']);
    const [open, setOpen] = useState(false);
    const handover = useHandover(t('handover:entry.network_error'));
    const { step } = handover;
    const close = () => {
        setOpen(false);
        handover.restart();
    };

    return (
        <>
            <Button onClick={() => setOpen(true)}>
                <Icon icon={QrCodeIcon} />
                {t('shell:handover')}
            </Button>
            <ResultDialog
                open={open}
                onOpenChange={(next) => (next ? setOpen(true) : close())}
                title={t(
                    step.name === 'done'
                        ? 'handover:done_title'
                        : 'handover:title',
                )}
            >
                {step.name === 'entry' && (
                    <HandoverEntry
                        code={handover.code}
                        error={handover.error ?? step.error}
                        processing={handover.processing}
                        onChange={handover.setCode}
                        onSubmit={handover.preview}
                    />
                )}
                {(step.name === 'preview' || step.name === 'done') && (
                    <HandoverOrderStep
                        order={step.order}
                        done={step.name === 'done'}
                        processing={handover.processing}
                        onComplete={handover.complete}
                        onClose={close}
                    />
                )}
                {step.name === 'refused' && (
                    <HandoverRefusalStep
                        refusal={step.refusal}
                        onRetry={handover.restart}
                        onClose={close}
                    />
                )}
            </ResultDialog>
        </>
    );
}
