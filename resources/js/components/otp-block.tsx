import { useId } from 'react';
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
import { useCountdown } from '@/hooks/use-countdown';
import { formatNumber } from '@/lib/format';

type OtpBlockProps = {
    title: string;
    /** Where the code went, masked ("092 *** 4410"). */
    target: string;
    length?: 4 | 6;
    value: string;
    onChange: (value: string) => void;
    onComplete?: (code: string) => void;
    /** Seconds until «إعادة الإرسال» is allowed (45 s on onboarding); a new `resendKey` restarts the wait. */
    resendAfter?: number;
    resendKey?: number;
    onResend?: () => void;
    error?: string;
    disabled?: boolean;
};

function ResendLine({
    seconds,
    error,
    disabled,
    onResend,
}: {
    seconds: number;
    error?: string;
    disabled: boolean;
    onResend?: () => void;
}) {
    const { t, i18n } = useTranslation('ui');
    const left = useCountdown(seconds);
    const clock = `${formatNumber(Math.floor(left / 60), i18n.language)}:${formatNumber(left % 60, i18n.language, { minimumIntegerDigits: 2 })}`;

    return (
        <>
            {error === undefined ? (
                <FieldDescription className="text-center">
                    {left > 0
                        ? t('otp.resend_in', { time: clock })
                        : t('otp.no_code')}
                </FieldDescription>
            ) : (
                <FieldError className="justify-center">{error}</FieldError>
            )}
            {onResend !== undefined && (
                <Button
                    variant="link"
                    size="sm"
                    disabled={left > 0 || disabled}
                    onClick={onResend}
                >
                    {t('otp.resend')}
                </Button>
            )}
        </>
    );
}

/**
 * The OTP verification block (OTP Input 306:198, 306:168 layout): a centred column of the title, the masked target,
 * the digit slots (left to right, Latin digits) and a caption with the resend countdown, or the error that says what
 * to do. Built on the kit InputOTP; slots shrink on narrow screens so six digits fit at 375 px.
 */
export function OtpBlock({
    title,
    target,
    length = 6,
    value,
    onChange,
    onComplete,
    resendAfter = 45,
    resendKey = 0,
    onResend,
    error,
    disabled = false,
}: OtpBlockProps) {
    const { t } = useTranslation('ui');
    const id = useId();

    return (
        <Field
            invalid={error !== undefined}
            className="items-center gap-3 text-center"
        >
            <FieldLabel htmlFor={id} className="flex-col gap-1 text-center">
                <span className="text-lg font-bold text-foreground">
                    {title}
                </span>
                <span className="text-sm font-normal text-foreground-secondary">
                    {t('otp.sent_to')} <bdi dir="ltr">{target}</bdi>
                </span>
            </FieldLabel>
            <InputOTP
                id={id}
                maxLength={length}
                value={value}
                onChange={onChange}
                onComplete={onComplete}
                disabled={disabled}
                aria-invalid={error !== undefined || undefined}
                containerClassName="justify-center"
            >
                <InputOTPGroup>
                    {Array.from({ length }, (_, index) => (
                        <InputOTPSlot key={index} index={index} />
                    ))}
                </InputOTPGroup>
            </InputOTP>
            <ResendLine
                key={resendKey}
                seconds={resendAfter}
                error={error}
                disabled={disabled}
                onResend={onResend}
            />
        </Field>
    );
}
