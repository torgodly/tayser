import { describe, expect, it } from 'vite-plus/test';

import { formatDate, formatMoney, formatNumber } from './format';

describe('format', () => {
    it('uses the chosen numbering system', () => {
        expect(formatNumber(1234.5, 'en')).toBe('1,234.5');
        expect(formatNumber(1234.5, 'ar')).not.toMatch(/[٠-٩]/);
    });

    it('converts minor units with the currency fraction digits', () => {
        expect(formatMoney(1999, 'USD', 'en')).toBe('$19.99');
        expect(formatMoney(12345, 'LYD', 'en')).toContain('12.345');
    });

    it('formats dates in the given time zone', () => {
        expect(
            formatDate('2026-01-15T00:00:00Z', 'en', {
                dateStyle: 'medium',
                timeZone: 'UTC',
            }),
        ).toBe('Jan 15, 2026');
    });
});
