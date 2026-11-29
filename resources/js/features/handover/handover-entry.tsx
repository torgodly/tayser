import { Camera01Icon } from '@hugeicons/core-free-icons';
import { useId, type FormEvent } from 'react';
import { useTranslation } from 'react-i18next';

import { Button } from '@/components/ui/button';
import {
    Field,
    FieldDescription,
    FieldError,
    FieldLabel,
} from '@/components/ui/field';
import { Icon } from '@/components/ui/icon';
import {
    InputOTP,
    InputOTPGroup,
    InputOTPSlot,
} from '@/components/ui/input-otp';
import { onlyLatinDigits } from '@/lib/digits';

type HandoverEntryProps = {
    code: string;
    /** Digits of a pickup code (config `fulfilment.pickup_code_length`; the owner may pick 4 or 6). */
    length: number;
    error?: string;
    processing: boolean;
    onChange: (code: string) => void;
    onSubmit: () => void;
    onScan: () => void;
};

/**
 * «رمز الاستلام · إدخال» (MW-1.4 4113:19927): where the customer finds the code, one slot per digit (typed, pasted,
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
    const complete = code.length === length;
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
                    {t('entry.label', { count: length })}
                </FieldLabel>
                <InputOTP
                    id={id}
                    autoFocus
                    maxLength={length}
                    value={code}
                    onChange={(value) => onChange(onlyLatinDigits(value))}
                    disabled={processing}
                    aria-invalid={error !== undefined || undefined}
                    containerClassName="justify-center"
                >
                    <InputOTPGroup>
                        {Array.from({ length }, (_, index) => (
                            <InputOTPSlot key={index} index={index} />
                        ))}
                    </InputOTPGroup>
                </InputOTP>
                {error === undefined ? (
                    <FieldDescription className="text-center">
                        {t('entry.hint')}
                    </FieldDescription>
                ) : (
                    <FieldError className="justify-center">{error}</FieldError>
                )}
            </Field>
            <div className="flex flex-col gap-2.5 pt-3 pb-8.5">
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
            </div>
        </form>
    );
}
