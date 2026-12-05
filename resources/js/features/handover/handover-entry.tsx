import { Camera01Icon } from '@hugeicons/core-free-icons';
import { useId, type FormEvent } from 'react';
import { useTranslation } from 'react-i18next';

import { ResultDialogActions } from '@/components/result-dialog';
import {
    isPickupCodeReady,
    PICKUP_CODE_MAX,
    PICKUP_CODE_MIN,
    PickupCodeInput,
} from '@/components/pickup-code-input';
import { Button } from '@/components/ui/button';
import {
    Field,
    FieldDescription,
    FieldError,
    FieldLabel,
} from '@/components/ui/field';
import { Icon } from '@/components/ui/icon';

type HandoverEntryProps = {
    code: string;
    /** The slots drawn (operations setting `pickup_code_length`); 4 to 8 digits are taken. */
    length: number;
    error?: string;
    processing: boolean;
    onChange: (code: string) => void;
    onSubmit: () => void;
    onScan: () => void;
};

/**
 * «رمز الاستلام · إدخال» (MW-1.4 4113:19927): where the customer finds the code, one slot per digit (4 to 8; typed, pasted,
 * or read by a barcode reader, which types and presses Enter), «تحقق», and «امسح بالكاميرا». Codes do not rotate,
 * so there is no «يتغيّر الرمز» hint.
 */
export function HandoverEntry({
    code,
    length,
    error,
    processing,
    onChange,
    onSubmit,
    onScan,
}: HandoverEntryProps) {
    const { t } = useTranslation('handover');
    const id = useId();
    const complete = isPickupCodeReady(code);
    const submit = (event: FormEvent) => {
        event.preventDefault();

        if (complete) {
            onSubmit();
        }
    };

    return (
        <form onSubmit={submit} className="flex flex-col gap-4">
            <p className="text-sm text-foreground-secondary">
                {t('entry.description')}
            </p>
            <Field
                invalid={error !== undefined}
                className="items-center gap-3 text-center"
            >
                <FieldLabel htmlFor={id} className="sr-only">
                    {t('entry.label', {
                        min: PICKUP_CODE_MIN,
                        max: PICKUP_CODE_MAX,
                    })}
                </FieldLabel>
                <PickupCodeInput
                    id={id}
                    autoFocus
                    length={length}
                    value={code}
                    onChange={onChange}
                    disabled={processing}
                    invalid={error !== undefined}
                />
                {error === undefined ? (
                    <FieldDescription className="text-center">
                        {t('entry.hint')}
                    </FieldDescription>
                ) : (
                    <FieldError className="justify-center">{error}</FieldError>
                )}
            </Field>
            <ResultDialogActions>
                <Button
                    type="submit"
                    size="xl"
                    variant={complete ? 'default' : 'tinted'}
                    aria-disabled={!complete || undefined}
                    loading={processing}
                >
                    {t('entry.verify')}
                </Button>
                <Button
                    type="button"
                    size="xl"
                    variant="ghost"
                    onClick={onScan}
                >
                    <Icon icon={Camera01Icon} />
                    {t('entry.scan')}
                </Button>
            </ResultDialogActions>
        </form>
    );
}
