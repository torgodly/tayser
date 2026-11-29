/** Arabic-Indic (٠-٩) and Eastern Arabic-Indic (۰-۹) digit ranges, in that order. */
const DIGIT_ZEROS = [0x0660, 0x06f0];

/** Maps Arabic-Indic and Eastern Arabic-Indic digits to Latin digits; other characters are kept. */
export function toLatinDigits(value: string): string {
    return value.replace(/[٠-٩۰-۹]/g, (digit) => {
        const code = digit.charCodeAt(0);
        const zero = DIGIT_ZEROS.find(
            (start) => code >= start && code <= start + 9,
        );

        return String(code - (zero ?? code));
    });
}

/** Keeps only the digits of a typed or pasted code, as Latin digits ("١٢ ٣-4" → "1234"). */
export function onlyLatinDigits(value: string): string {
    return toLatinDigits(value).replace(/\D/g, '');
}
