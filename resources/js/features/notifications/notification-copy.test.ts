import { describe, expect, it } from 'vite-plus/test';

import { createI18n } from '@/lib/i18n';

import notifications from '../../../../lang/frontend/en/notifications.json';
import {
    groupByDay,
    notificationDetails,
    notificationTitle,
    notificationType,
    type NotificationItem,
} from './notification-copy';

const i18n = createI18n('en', { notifications });
const t = i18n.getFixedT('en', 'notifications');

const item = (overrides: Partial<NotificationItem>): NotificationItem => ({
    id: '1',
    kind: 'orders.new_order',
    params: { reference: 'TS-10482', customer: 'Salem W.' },
    target: '/merchant/orders',
    open_url: '/merchant/notifications/1/open',
    read: false,
    created_at: '2026-11-29T09:20:00Z',
    ...overrides,
});

describe('notification copy', () => {
    it('words a kind with its customer and falls back for unknown kinds', () => {
        expect(notificationTitle(t, item({}))).toBe('New order from Salem W.');
        expect(notificationTitle(t, item({ kind: 'unknown.thing' }))).toBe(
            'New alert',
        );
    });

    it('gives each kind its tone', () => {
        expect(notificationType('orders.new_order')).toBe('message');
        expect(notificationType('orders.sale_confirmed')).toBe('success');
        expect(notificationType('orders.deadline_near')).toBe('warning');
        expect(notificationType('billing.auto_debit_failed')).toBe('danger');
        expect(notificationType('catalog.category_sale_mode_changed')).toBe(
            'info',
        );
    });

    it('lists the reference and the amount', () => {
        expect(
            notificationDetails(
                item({ params: { reference: 'TS-1', amount: 375_000 } }),
                'en',
                false,
            ),
        ).toBe('\u2068375.00 LYD\u2069 · \u2068TS-1\u2069');
    });

    it('always has a detail line: the hint, how long ago, then the reference (QA M06)', () => {
        const now = new Date('2026-11-29T09:25:00Z').getTime();

        expect(
            notificationDetails(item({}), 'en', true, t, now).replaceAll(
                /[\u2068\u2069]/g,
                '',
            ),
        ).toBe('Accept it within 24 hours · 5 minutes ago · TS-10482');
    });

    it('groups by day: today, yesterday, then the date', () => {
        const now = new Date('2026-11-29T12:00:00');
        const days = groupByDay(
            [
                item({ id: 'a', created_at: '2026-11-29T10:00:00' }),
                item({ id: 'b', created_at: '2026-11-28T10:00:00' }),
                item({ id: 'c', created_at: '2026-11-20T10:00:00' }),
            ],
            t,
            'en',
            now,
        );

        expect(days.map((day) => day.label)).toEqual([
            'Today',
            'Yesterday',
            'November 20, 2026',
        ]);
    });
});
