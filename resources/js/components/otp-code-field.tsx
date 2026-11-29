import { Link } from '@inertiajs/react';
import { useId } from 'react';
import { useTranslation } from 'react-i18next';

import { buttonVariants } from '@/components/ui/button';
import { Field, FieldLabel } from '@/components/ui/field';
import {
    InputOTP,
    InputOTPGroup,
    InputOTPSlot,
} from '@/components/ui/input-otp';
import { useCountdown } from '@/hooks/use-countdown';
import { formatNumber } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { RouteDefinition } from '@/wayfinder';

type OtpCodeFieldProps = {
    /** Where the code went, as shown on the screen ("092 *** 4410"). */
    target: string;
    /** Seconds until a new code may be sent (45 s after the last one). */
    resendIn: number;
    /** Sends a new code (a POST route); shown once the countdown ends. */
    resend: RouteDefinition<'post'>;
    error?: string;
    name?: string;
    /** Focus the first slot on load (off when other fields come first). */
    autoFocus?: boolean;
};

/**
 * The 6-digit code of the public screens (OTP Input 306:198, lg): six 52 × 56 slots, left to right, gap 8, then one
 * centred Body/SM caption 12 below: the target and the resend countdown (Text/Tertiary), or «لم يصلك الرمز؟ إعادة
 * الإرسال» once it ends (Text/Brand). An error (Text/Danger) goes above that line and never hides it, so the
 * applicant still sees when a new code can be sent. The value is submitted as `code` by the surrounding form.
 */
export function OtpCodeField({
    target,
    resendIn,
    resend,
    error,
    name = 'code',
    autoFocus = true,
}: OtpCodeFieldProps) {
    const { t, i18n } = useTranslation('auth');
    const id = useId();
    const left = useCountdown(resendIn);
    const clock = `${formatNumber(Math.floor(left / 60), i18n.language)}:${formatNumber(left % 60, i18n.language, { minimumIntegerDigits: 2 })}`;

    return (
        <Field
            invalid={error !== undefined}
            className="w-full items-center gap-3 text-center"
        >
            <FieldLabel htmlFor={id} className="sr-only">
                {t('otp.label')}
            </FieldLabel>
            <InputOTP
                id={id}
                name={name}
                maxLength={6}
                autoComplete="one-time-code"
                autoFocus={autoFocus}
                aria-invalid={error !== undefined || undefined}
                containerClassName="w-fit! justify-center self-center"
            >
                <InputOTPGroup>
                    {Array.from({ length: 6 }, (_, index) => (
                        <InputOTPSlot key={index} index={index} />
                    ))}
                </InputOTPGroup>
            </InputOTP>
            <div className="flex flex-col items-center gap-1">
                {error !== undefined && (
                    <p
                        role="alert"
                        className="text-xs text-destructive-subtle-foreground"
                    >
                        {error}
                    </p>
                )}
                {left > 0 ? (
                    <p
                        className="text-xs text-muted-foreground"
                        aria-live="off"
                    >
                        {t('otp.sent_wait', { phone: target, time: clock })}
                    </p>
                ) : (
                    <p className="flex flex-wrap items-center justify-center gap-1 text-xs text-brand-subtle-foreground">
                        {t('otp.no_code')}
                        <Link
                            href={resend}
                            method="post"
                            as="button"
                            preserveScroll
                            className={cn(
                                buttonVariants({ variant: 'link', size: 'sm' }),
                                'h-6 text-xs',
                            )}
                        >
                            {t('otp.resend')}
                        </Link>
                    </p>
                )}
            </div>
        </Field>
    );
}
