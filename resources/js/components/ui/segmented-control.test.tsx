// @vitest-environment jsdom
import { cleanup, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, describe, expect, it } from 'vite-plus/test';

import {
    SegmentedControl,
    SegmentedControlItem,
} from '@/components/ui/segmented-control';
import { renderWithProviders } from '@/test/render-with-providers';

afterEach(cleanup);

describe('SegmentedControl', () => {
    it('keeps the active segment selected when it is pressed again', async () => {
        renderWithProviders(
            <SegmentedControl defaultValue={['month']} aria-label="Period">
                <SegmentedControlItem value="week">Week</SegmentedControlItem>
                <SegmentedControlItem value="month">Month</SegmentedControlItem>
            </SegmentedControl>,
        );
        const month = screen.getByRole('button', { name: 'Month' });

        month.focus();
        await userEvent.keyboard(' ');
        await userEvent.click(month);

        expect(month.getAttribute('aria-pressed')).toBe('true');
    });

    it('moves the selection to another segment', async () => {
        renderWithProviders(
            <SegmentedControl defaultValue={['month']} aria-label="Period">
                <SegmentedControlItem value="week">Week</SegmentedControlItem>
                <SegmentedControlItem value="month">Month</SegmentedControlItem>
            </SegmentedControl>,
        );

        await userEvent.click(screen.getByRole('button', { name: 'Week' }));

        expect(
            screen
                .getByRole('button', { name: 'Week' })
                .getAttribute('aria-pressed'),
        ).toBe('true');
        expect(
            screen
                .getByRole('button', { name: 'Month' })
                .getAttribute('aria-pressed'),
        ).toBe('false');
    });
});
