import { formatNumber } from '@/lib/format';

/**
 * The typed amount as the design draws it while the field is not being edited: grouped («3,750.00»), or whole
 * dinars where a compact field drops zero decimals («4,900»). The form keeps the plain string the server parses.
 */
export function groupedAmount(
    value: string,
    locale: string,
    compact: boolean,
): string {
    const amount = Number(value.replaceAll(',', ''));

    if (value.trim() === '' || Number.isNaN(amount)) {
        return value;
    }

    const decimals = compact && Number.isInteger(amount) ? 0 : 2;

    return formatNumber(amount, locale, {
        minimumFractionDigits: decimals,
        maximumFractionDigits: decimals,
    });
}

/**
 * The amount a focused field starts from: no grouping and no trailing zero decimals («4000.00» → «4000», «3750.50»
 * → «3750.5»), so the merchant edits the number itself rather than a «.00» they did not type.
 */
export function editableAmount(value: string): string {
    const plain = plainAmount(value);

    return plain.includes('.') ? plain.replace(/\.?0+$/, '') : plain;
}

/** What an amount field keeps while typing: digits and the decimal point («3,750.00» → «3750.00»). */
export function plainAmount(typed: string): string {
    return typed.replace(/[^\d.]/g, '');
}
