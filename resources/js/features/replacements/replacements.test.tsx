// @vitest-environment jsdom
import { cleanup, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import i18next from 'i18next';
import { afterEach, describe, expect, it, vi } from 'vite-plus/test';

import { renderWithProviders } from '@/test/render-with-providers';

import replacements from '../../../../lang/frontend/en/replacements.json';
import { ReplacementKpis } from './replacement-kpis';
import { ReplacementPanelActions } from './replacement-panel-actions';
import { actionsFor } from './replacement-row-actions';
import { problemHint } from './replacement-status';
import type { ReplacementDetails } from './types';

afterEach(cleanup);

const request: ReplacementDetails = {
    public_id: '01req',
    reference: 'EX-2041',
    status: 'new',
    branch: { public_id: '01br', name: 'Gargaresh branch' },
    order: { reference: 'TS-10477', total_amount: 2880, fulfilment: 'pickup' },
    product: {
        name: 'Lenovo IdeaPad 3',
        options: null,
        image: null,
        noun: 'laptop',
        grammatical_gender: null,
    },
    customer: {
        name: 'Maryam A.',
        first_name: 'Maryam',
        phone: '091 ••• 3304',
        gender: 'female',
    },
    defect_summary: 'Keys',
    within_window: true,
    goodwill: false,
    rejection_reason: null,
    rejection_note: null,
    arbitration_decision: null,
    respond_by: '2026-12-07T12:00:00Z',
    inspection_by: null,
    replace_by: null,
    replaced_at: null,
    closed_at: null,
    created_at: '2026-12-05T09:00:00Z',
    defect_description: 'Some keys do not respond',
    category: 'Laptops',
    delivered_at: '2026-12-01T09:00:00Z',
    window_day: 4,
    window_days: 7,
    delivery_address: null,
    plan: { months: 12, monthly_amount: 240 },
    line_amount: 2880,
    inspection_method: null,
    accepted_at: null,
    received_at: null,
    decided_at: null,
    supplier_ordered_at: null,
    supplier_days: 5,
    replacement_ready_at: null,
    replacement_branch: null,
    code_length: 4,
    code_locked_until: null,
    escalated_at: null,
    disputed_at: null,
    dispute_note: null,
    dispute_by: null,
    arbitration_note: null,
    arbitrated_at: null,
    photos: { customer: [], inspection: [] },
    stock: [
        {
            public_id: '01br',
            name: 'Gargaresh branch',
            available: 0,
            own: true,
        },
    ],
};

describe('ReplacementKpis', () => {
    it('reads in Figma order, marks the tab and toggles it back to every request', async () => {
        const onTab = vi.fn();
        renderWithProviders(
            <ReplacementKpis
                counts={{
                    new: 2,
                    due_today: 1,
                    inspecting: 1,
                    replaced: 1,
                    rejected: 0,
                    refreshed_at: '',
                }}
                tab="new"
                onTab={onTab}
            />,
            { replacements },
        );

        const cards = screen.getAllByRole('button');
        expect(cards.map((card) => card.textContent?.split(/\d/)[0])).toEqual([
            'New',
            'Replaced',
            'Inspecting',
            'Rejected',
        ]);
        expect(cards[0]?.getAttribute('aria-pressed')).toBe('true');

        await userEvent.click(screen.getByRole('button', { name: /New/ }));
        await userEvent.click(screen.getByRole('button', { name: /Rejected/ }));

        expect(onTab).toHaveBeenNthCalledWith(1, null);
        expect(onTab).toHaveBeenNthCalledWith(2, 'rejected');
    });
});

describe('ReplacementPanelActions', () => {
    it('offers accept and reject while the reply runs, and turns them off once it passed', async () => {
        const onStep = vi.fn();
        renderWithProviders(
            <ReplacementPanelActions
                request={request}
                deadlinePassed={false}
                onStep={onStep}
                onBack={vi.fn()}
            />,
            { replacements },
        );

        await userEvent.click(
            screen.getByRole('button', { name: 'Accept for inspection' }),
        );
        await userEvent.click(
            screen.getByRole('button', { name: 'Reject request' }),
        );
        expect(onStep.mock.calls).toEqual([['method'], ['reasons']]);

        cleanup();
        renderWithProviders(
            <ReplacementPanelActions
                request={request}
                deadlinePassed
                onStep={onStep}
                onBack={vi.fn()}
            />,
            { replacements },
        );
        expect(
            screen.getByRole('button', { name: 'Accept for inspection' }),
        ).toHaveProperty('disabled', true);
        expect(screen.getByRole('alert')).toBeTruthy();
    });

    it('sends a confirmed defect without stock to «no replacement», and hides the rejection after Tayser ruled', async () => {
        const onStep = vi.fn();
        renderWithProviders(
            <ReplacementPanelActions
                request={{
                    ...request,
                    status: 'inspecting',
                    arbitration_decision: 'replace',
                    replace_by: '2026-12-08T09:00:00Z',
                }}
                deadlinePassed={false}
                onStep={onStep}
                onBack={vi.fn()}
            />,
            { replacements },
        );

        await userEvent.click(
            screen.getByRole('button', { name: 'Defect confirmed · replace' }),
        );
        expect(onStep).toHaveBeenCalledWith('no_replacement');
        expect(
            screen.queryByRole('button', { name: 'No defect · reject' }),
        ).toBeNull();
    });
});

describe('row actions and hints', () => {
    it('offers the next decision the status allows', () => {
        expect(actionsFor(request)).toEqual(['open', 'accept', 'reject']);
        expect(actionsFor({ ...request, status: 'replacement_ready' })).toEqual(
            ['open', 'handover'],
        );
        expect(actionsFor({ ...request, status: 'disputed' })).toEqual([
            'open',
        ]);
    });

    it('warns under a day left to reply and shows a rejection reason in Danger', async () => {
        await i18next.init({ lng: 'en', resources: { en: { replacements } } });
        const now = Date.parse('2026-12-07T00:00:00Z');

        expect(problemHint(i18next.t, request, now, 'en')).toEqual({
            text: '1 day left to reply',
            tone: 'warning',
        });
        expect(
            problemHint(
                i18next.t,
                {
                    ...request,
                    status: 'rejected',
                    rejection_reason: 'misuse_damage',
                },
                now,
                'en',
            ),
        ).toEqual({
            text: 'Not a factory defect',
            tone: 'danger',
        });
    });
});
