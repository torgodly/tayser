import { useId, useState, type FormEvent } from 'react';
import { useTranslation } from 'react-i18next';

import { ResultDialog } from '@/components/result-dialog';
import { Button } from '@/components/ui/button';
import { Field, FieldError, FieldLabel } from '@/components/ui/field';
import {
    InputOTP,
    InputOTPGroup,
    InputOTPSlot,
} from '@/components/ui/input-otp';
import { onlyLatinDigits } from '@/lib/digits';
import { formatDateTime } from '@/lib/format';
import merchant from '@/routes/merchant';

import { DialogError } from './dialog-error';
import { SendFailedDialog } from './send-failed-dialog';
import type { ReplacementDetails } from './types';
import { useDecision } from './use-decision';

/**
 * «تسليم البديل برمز الاستلام» (MW-5.3): the customer shows the pickup code from the app; the right code hands the
 * replacement over (and takes it off the stock). Three wrong codes lock it for 15 minutes.
 */
export function HandoverDialog({
    request,
    onBack,
    onClose,
}: {
    request: ReplacementDetails;
    onBack: () => void;
    onClose: () => void;
}) {
    const { t, i18n } = useTranslation('replacements');
    const id = useId();
    const [code, setCode] = useState('');
    const decision = useDecision(
        merchant.exchanges.handover.store.url(request.public_id),
    );
    const error = decision.error('code');
    const submit = (event: FormEvent) => {
        event.preventDefault();
        decision.send({ code });
    };

    return (
        <ResultDialog
            title={t('handover.title')}
            open
            focusStep
            onOpenChange={(open) => !open && onClose()}
        >
            <p className="text-sm text-foreground-secondary">
                {t('handover.description', {
                    name: request.customer.first_name,
                })}
            </p>
            <form onSubmit={submit} className="flex flex-col gap-2.5">
                <Field invalid={error !== undefined}>
                    <FieldLabel htmlFor={id}>{t('handover.code')}</FieldLabel>
                    <InputOTP
                        id={id}
                        maxLength={request.code_length}
                        value={code}
                        onChange={(value) => setCode(onlyLatinDigits(value))}
                        disabled={decision.processing}
                        aria-invalid={error !== undefined || undefined}
                        containerClassName="justify-center"
                    >
                        <InputOTPGroup>
                            {Array.from(
                                { length: request.code_length },
                                (_, index) => (
                                    <InputOTPSlot key={index} index={index} />
                                ),
                            )}
                        </InputOTPGroup>
                    </InputOTP>
                    <FieldError>
                        {error ??
                            (request.code_locked_until === null
                                ? undefined
                                : t('handover.locked', {
                                      time: formatDateTime(
                                          request.code_locked_until,
                                          i18n.language,
                                      ),
                                  }))}
                    </FieldError>
                </Field>
                <DialogError message={decision.error('request')} />
                <Button
                    type="submit"
                    size="xl"
                    loading={decision.processing}
                    disabled={code.length < request.code_length}
                >
                    {t('handover.submit')}
                </Button>
                <Button
                    type="button"
                    size="xl"
                    variant="ghost"
                    onClick={onBack}
                >
                    {t('common.back')}
                </Button>
            </form>
            <SendFailedDialog decision={decision} onBack={onClose} />
        </ResultDialog>
    );
}
