import { useId, type FormEvent } from 'react';
import { useTranslation } from 'react-i18next';

import { Button } from '@/components/ui/button';
import {
    Field,
    FieldDescription,
    FieldError,
    FieldLabel,
} from '@/components/ui/field';
import {
    InputOTP,
    InputOTPGroup,
    InputOTPSlot,
} from '@/components/ui/input-otp';
import { onlyLatinDigits } from '@/lib/digits';

/** Digits of a pickup code (domain.md: 4). */
export const PICKUP_CODE_DIGITS = 4;

type HandoverEntryProps = {
    code: string;
    error?: string;
    processing: boolean;
    onChange: (code: string) => void;
    onSubmit: () => void;
};

/**
 * «رمز الاستلام · إدخال» (MW-1.4 4113:19927): where the customer finds the code, the digit slots (typed, pasted or
 * read by a barcode reader, which types and presses Enter) and «تحقق».
 */
export function HandoverEntry({
    code,
    error,
    processing,
    onChange,
    onSubmit,
}: HandoverEntryProps) {
    const { t } = useTranslation('handover');
    const id = useId();
    const submit = (event: FormEvent) => {
        event.preventDefault();

        if (code.length === PICKUP_CODE_DIGITS) {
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
                    {t('entry.label')}
                </FieldLabel>
                <InputOTP
                    id={id}
                    autoFocus
                    maxLength={PICKUP_CODE_DIGITS}
                    value={code}
                    onChange={(value) => onChange(onlyLatinDigits(value))}
                    disabled={processing}
                    aria-invalid={error !== undefined || undefined}
                    containerClassName="justify-center"
                >
                    <InputOTPGroup>
                        {Array.from(
                            { length: PICKUP_CODE_DIGITS },
                            (_, index) => (
                                <InputOTPSlot key={index} index={index} />
                            ),
                        )}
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
            <div className="flex flex-col pt-3 pb-8.5">
                <Button
                    type="submit"
                    size="xl"
                    variant={
                        code.length === PICKUP_CODE_DIGITS
                            ? 'default'
                            : 'tinted'
                    }
                    aria-disabled={
                        code.length !== PICKUP_CODE_DIGITS || undefined
                    }
                    loading={processing}
                >
                    {t('entry.verify')}
                </Button>
            </div>
        </form>
    );
}
