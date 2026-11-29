import { describe, expect, it } from 'vite-plus/test';

import {
    formatAmount,
    formatCount,
    formatDate,
    formatDateTime,
    formatMoney,
    formatNumber,
    formatPercent,
    formatRelativeDateTime,
    formatRelativeTime,
    formatShortMonth,
    formatWeekdayDate,
} from './format';

describe('format', () => {
    it('uses the chosen numbering system', () => {
        expect(formatNumber(1234.5, 'en')).toBe('1,234.5');
        expect(formatNumber(1234.5, 'ar')).not.toMatch(/[٠-٩]/);
    });

    it('caps large counts at 99+', () => {
        expect(formatCount(7, 'ar')).toBe('7');
        expect(formatCount(99, 'en')).toBe('99');
        expect(formatCount(100, 'en')).toBe('99+');
        expect(formatCount(12_345, 'ar')).toBe('99+');
    });

    it('formats percentages without direction marks', () => {
        expect(formatPercent(100, 'ar')).toBe('100%');
        expect(formatPercent(45.4, 'en')).toBe('45%');
    });

    it('formats dirham as dinar with 2 decimals and the locale suffix', () => {
        expect(formatMoney(4_500_000, 'ar')).toBe('4,500.00 د.ل');
        expect(formatMoney(4_500_000, 'en')).toBe('4,500.00 LYD');
        expect(formatMoney(62_505, 'en')).toBe('62.51 LYD');
        expect(formatMoney(0, 'ar')).toBe('0.00 د.ل');
    });

    it('rounds a worked example to whole dinars, with or without the suffix', () => {
        expect(formatMoney(4_500_000, 'ar', { decimals: 0 })).toBe('4,500 د.ل');
        expect(formatAmount(3_750_000, 'ar', { decimals: 0 })).toBe('3,750');
        expect(formatAmount(375_000, 'ar')).toBe('375.00');
    });

    it('joins a date and a time with « · » and relates recent days', () => {
        const now = new Date(2026, 10, 29, 12, 0);

        expect(
            formatDateTime(new Date(2026, 9, 19, 10, 24).toISOString(), 'ar'),
        ).toBe('19 أكتوبر · 10:24 ص');
        expect(
            formatRelativeDateTime(
                new Date(2026, 10, 28, 16, 20).toISOString(),
                'ar',
                now,
            ),
        ).toBe('أمس · 4:20 م');
        expect(
            formatRelativeDateTime(
                new Date(2026, 10, 29, 9, 5).toISOString(),
                'ar',
                now,
            ),
        ).toBe('اليوم · 9:05 ص');
        expect(
            formatRelativeDateTime(
                new Date(2026, 10, 2, 9, 5).toISOString(),
                'ar',
                now,
            ),
        ).toBe('2 نوفمبر · 9:05 ص');
    });

    it('formats dates in the given time zone', () => {
        expect(
            formatDate('2026-01-15T00:00:00Z', 'en', {
                dateStyle: 'medium',
                timeZone: 'UTC',
            }),
        ).toBe('Jan 15, 2026');
    });

    it('shortens months to three letters for tight axes (MW-1.0 chart)', () => {
        expect(formatShortMonth('2026-11', 'ar')).toBe('نوف');
        expect(formatShortMonth('2026-09', 'ar')).toBe('سبت');
        expect(formatShortMonth('2026-11', 'en')).toBe('Nov');
    });

    it('says how long ago, short, as the lists draw it', () => {
        const now = new Date('2026-11-29T10:00:00Z').getTime();

        expect(formatRelativeTime('2026-11-29T09:57:00Z', 'ar', now)).toBe(
            'قبل 3 د',
        );
        expect(formatRelativeTime('2026-11-29T08:00:00Z', 'ar', now)).toBe(
            'قبل 2 س',
        );
        expect(formatRelativeTime('2026-11-27T10:00:00Z', 'ar', now)).toBe(
            'قبل 2 ي',
        );
        expect(formatRelativeTime('2026-11-29T09:57:00Z', 'en', now)).toMatch(
            /3/,
        );
    });

    it('writes the weekday and the date without a comma between them', () => {
        expect(formatWeekdayDate('2026-10-21T12:00:00Z', 'ar')).toBe(
            'الأربعاء 21 أكتوبر',
        );
    });
});
