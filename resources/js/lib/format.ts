/** Product decision: one numbering system for all locales ('latn' or 'arab'). */
const NUMBERING_SYSTEM = 'latn';

/** Formats a plain number for display in the given locale. */
export function formatNumber(
    value: number,
    locale: string,
    options: Intl.NumberFormatOptions = {},
): string {
    return new Intl.NumberFormat(locale, {
        numberingSystem: NUMBERING_SYSTEM,
        ...options,
    }).format(value);
}

/** Integer minor units to a currency string; fraction digits come from the currency (LYD has 3). */
export function formatMoney(
    minorUnits: number,
    currency: string,
    locale: string,
): string {
    const formatter = new Intl.NumberFormat(locale, {
        style: 'currency',
        currency,
        numberingSystem: NUMBERING_SYSTEM,
    });
    const fractionDigits =
        formatter.resolvedOptions().maximumFractionDigits ?? 2;

    return formatter.format(minorUnits / 10 ** fractionDigits);
}

/** Formats an ISO date string for display in the given locale. */
export function formatDate(
    value: string,
    locale: string,
    options: Intl.DateTimeFormatOptions = { dateStyle: 'medium' },
): string {
    return new Intl.DateTimeFormat(locale, {
        numberingSystem: NUMBERING_SYSTEM,
        ...options,
    }).format(new Date(value));
}
