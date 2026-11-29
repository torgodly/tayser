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
/** Counts above this read «99+» in pills and counters, so a badge never outgrows its slot. */
export const COUNT_CAP = 99;

/** A count for a pill or counter: «99+» above the cap, otherwise the locale's number. */
export function formatCount(value: number, locale: string): string {
    return value > COUNT_CAP
        ? `${formatNumber(COUNT_CAP, locale)}+`
        : formatNumber(value, locale);
}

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

/** Whole dinars of an integer dirham amount, for chart values (axes and bars). */
export function toWholeDinars(dirham: number): number {
    return Math.round(dirham / DIRHAM_PER_DINAR);
}

/** Integer dirham as a form field's plain dinar value ("4900.00"): no grouping or suffix, the server parses it. */
export function formatAmountInput(dirham: number | null): string {
    return dirham === null ? '' : (dirham / DIRHAM_PER_DINAR).toFixed(2);
}

/** "TS-10493 وTS-10494": a short list joined the locale's way. */
export function formatList(values: string[], locale: string): string {
    return new Intl.ListFormat(locale, {
        style: 'long',
        type: 'conjunction',
    }).format(values);
}

/**
 * Integer dirham split for KPI values that mute the decimals ("412,300" + ".00", KPI Card · Shell): no currency
 * suffix, the card's sub line names it.
 */
export function formatAmountParts(
    dirham: number,
    locale: string,
): { whole: string; decimals: string } {
    const format = new Intl.NumberFormat(locale, {
        numberingSystem: NUMBERING_SYSTEM,
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
        roundingMode: 'halfExpand',
    });
    const parts = format.formatToParts(dirham / DIRHAM_PER_DINAR);
    const decimalAt = parts.findIndex((part) => part.type === 'decimal');
    const join = (from: number, to?: number) =>
        parts
            .slice(from, to)
            .map((part) => part.value)
            .join('');

    return decimalAt === -1
        ? { whole: join(0), decimals: '' }
        : { whole: join(0, decimalAt), decimals: join(decimalAt) };
}
