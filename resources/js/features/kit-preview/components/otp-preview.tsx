import { useTranslation } from 'react-i18next';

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
import {
    PreviewRow,
    PreviewSection,
} from '@/features/kit-preview/components/preview-section';

const lengths = [4, 6] as const;

type OtpSampleProps = {
    length: number;
    value: string;
    size?: 'md' | 'lg';
    focusedSlot?: number;
};

/** One OTP field as drawn (306:168): label, slots and caption centred in a column. */
function OtpSample({
    length,
    value,
    size = 'lg',
    focusedSlot,
    invalid = false,
}: OtpSampleProps & { invalid?: boolean }) {
    const { t } = useTranslation('kit');

    return (
        <Field
            invalid={invalid}
            className="w-auto items-center gap-3 text-center *:w-auto"
        >
            <FieldLabel className="sr-only">{t('sections.otp')}</FieldLabel>
            <InputOTP maxLength={length} defaultValue={value}>
                <InputOTPGroup>
                    {Array.from({ length }, (_, index) => (
                        <InputOTPSlot
                            key={index}
                            index={index}
                            size={size}
                            {...(index === focusedSlot && {
                                'data-active': true,
                            })}
                        />
                    ))}
                </InputOTPGroup>
            </InputOTP>
            {invalid ? (
                <FieldError icon={false} className="justify-center">
                    {t('sample.otp_error')}
                </FieldError>
            ) : (
                <FieldDescription className="text-center">
                    {t('sample.otp_caption')}
                </FieldDescription>
            )}
        </Field>
    );
}

/** OTP Input (306:198): 4 and 6 digits, typing, focused slot and error, digit sizes lg and md. */
export function OtpPreview() {
    const { t } = useTranslation('kit');

    return (
        <PreviewSection id="otp" title={t('sections.otp')} figmaNode="306:198">
            {lengths.map((length) => (
                <PreviewRow key={length} label={`otp · ${length}`}>
                    <OtpSample length={length} value="77" focusedSlot={2} />
                    <OtpSample
                        length={length}
                        value={'7'.repeat(length)}
                        invalid
                    />
                </PreviewRow>
            ))}
            <PreviewRow label="otp · md">
                <OtpSample length={4} value="12" size="md" focusedSlot={2} />
            </PreviewRow>
        </PreviewSection>
    );
}
