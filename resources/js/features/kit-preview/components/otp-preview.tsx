import { useTranslation } from 'react-i18next';

import {
    InputOTP,
    InputOTPGroup,
    InputOTPSlot,
} from '@/components/ui/input-otp';
import {
    PreviewRow,
    PreviewSection,
} from '@/features/kit-preview/components/preview-section';

const lengths = [4, 6] as const;

/** OTP Input (306:198): 4 and 6 digits, typing and error, digit sizes lg and md. */
export function OtpPreview() {
    const { t } = useTranslation('kit');

    return (
        <PreviewSection id="otp" title={t('sections.otp')} figmaNode="306:198">
            {lengths.map((length) => (
                <PreviewRow key={length} label={`otp · ${length}`}>
                    <div className="flex flex-col items-center gap-3">
                        <InputOTP
                            maxLength={length}
                            defaultValue="77"
                            aria-label={t('sections.otp')}
                        >
                            <InputOTPGroup>
                                {Array.from({ length }, (_, index) => (
                                    <InputOTPSlot key={index} index={index} />
                                ))}
                            </InputOTPGroup>
                        </InputOTP>
                        <p className="text-center text-xs text-muted-foreground">
                            {t('sample.otp_caption')}
                        </p>
                    </div>
                    <div className="flex flex-col items-center gap-3">
                        <InputOTP
                            maxLength={length}
                            defaultValue={'7'.repeat(length)}
                            aria-invalid
                            aria-label={t('sections.otp')}
                        >
                            <InputOTPGroup>
                                {Array.from({ length }, (_, index) => (
                                    <InputOTPSlot key={index} index={index} />
                                ))}
                            </InputOTPGroup>
                        </InputOTP>
                        <p className="text-center text-xs text-destructive-subtle-foreground">
                            {t('sample.otp_error')}
                        </p>
                    </div>
                </PreviewRow>
            ))}
            <PreviewRow label="otp · md">
                <InputOTP
                    maxLength={4}
                    defaultValue="12"
                    aria-label={t('sections.otp')}
                >
                    <InputOTPGroup>
                        {Array.from({ length: 4 }, (_, index) => (
                            <InputOTPSlot key={index} index={index} size="md" />
                        ))}
                    </InputOTPGroup>
                </InputOTP>
            </PreviewRow>
        </PreviewSection>
    );
}
