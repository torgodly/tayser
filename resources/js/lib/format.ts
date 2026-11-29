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

/**
 * A whole percentage ("45%"). The sign is appended by hand: Intl's percent pattern adds
 * direction marks in some ICU builds, so server and browser output would differ.
 */
export function formatPercent(value: number, locale: string): string {
    return `${formatNumber(Math.round(value), locale)}%`;
}

/** Dirham per dinar: amounts arrive as integer dirham (ADR 0002). */
const DIRHAM_PER_DINAR = 1000;

/** Currency suffix per locale, as drawn in the design ("4,500.00 د.ل"). */
const CURRENCY_SUFFIX: Record<string, string> = { ar: 'د.ل', en: 'LYD' };

/** Integer dirham to the designed money string: 2 decimals, Latin digits, suffix. */
export function formatMoney(dirham: number, locale: string): string {
    const amount = new Intl.NumberFormat(locale, {
        numberingSystem: NUMBERING_SYSTEM,
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
        roundingMode: 'halfExpand',
    }).format(dirham / DIRHAM_PER_DINAR);
    const language = locale.split('-')[0] ?? locale;

    return `${amount} ${CURRENCY_SUFFIX[language] ?? CURRENCY_SUFFIX.en}`;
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
