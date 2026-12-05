import {
    InputOTP,
    InputOTPGroup,
    InputOTPSlot,
} from '@/components/ui/input-otp';
import { onlyLatinDigits } from '@/lib/digits';

/** A pickup code is 4 to 8 digits: a code issued under an earlier `pickup_code_length` stays valid (PickupCodeCheck). */
export const PICKUP_CODE_MIN = 4;
export const PICKUP_CODE_MAX = 8;

/** Enough digits to send: the backend checks the code itself, whatever the current setting. */
export const isPickupCodeReady = (code: string): boolean =>
    code.length >= PICKUP_CODE_MIN && code.length <= PICKUP_CODE_MAX;

type PickupCodeInputProps = {
    id: string;
    /** The slots drawn at rest: the operations setting `pickup_code_length` (Figma's OTP Input). */
    length: number;
    value: string;
    onChange: (code: string) => void;
    disabled?: boolean;
    invalid?: boolean;
    autoFocus?: boolean;
};

/**
 * The pickup code's digit slots (MW-1.4 4113:19927, MW-4.1 4159:62234). It draws the current setting's slots, as
 * Figma does, but takes 4 to 8 digits: typing past the last slot adds one (up to 8), so an older, longer code shows
 * every digit it holds, and a shorter one can be sent from its fourth digit (the empty slots keep their dots).
 */
export function PickupCodeInput({
    id,
    length,
    value,
    onChange,
    disabled,
    invalid = false,
    autoFocus = false,
}: PickupCodeInputProps) {
    const slots = Math.min(
        PICKUP_CODE_MAX,
        Math.max(length, PICKUP_CODE_MIN, value.length),
    );

    return (
        <InputOTP
            id={id}
            autoFocus={autoFocus}
            maxLength={PICKUP_CODE_MAX}
            value={value}
            onChange={(next) => onChange(onlyLatinDigits(next))}
            disabled={disabled}
            aria-invalid={invalid || undefined}
            containerClassName="justify-center"
            // A pickup code is read aloud or scanned, never stored: no password-manager badge nudging the slots.
            pushPasswordManagerStrategy="none"
        >
            <InputOTPGroup>
                {Array.from({ length: slots }, (_, index) => (
                    <InputOTPSlot key={index} index={index} />
                ))}
            </InputOTPGroup>
        </InputOTP>
    );
}
