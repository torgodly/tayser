import { describe, expect, it } from 'vite-plus/test';

import { onlyLatinDigits, toLatinDigits } from './digits';

describe('digits', () => {
    it('maps both Arabic digit systems to Latin digits', () => {
        expect(toLatinDigits('٠١٢٣٤٥٦٧٨٩')).toBe('0123456789');
        expect(toLatinDigits('۰۱۲۳۴۵۶۷۸۹')).toBe('0123456789');
        expect(toLatinDigits('رمز 12')).toBe('رمز 12');
    });

    it('keeps only the digits of a formatted code', () => {
        expect(onlyLatinDigits(' ١٢٣ 456 ')).toBe('123456');
        expect(onlyLatinDigits('12-34')).toBe('1234');
    });
});
