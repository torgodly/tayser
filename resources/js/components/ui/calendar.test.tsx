// @vitest-environment jsdom
import { cleanup, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, describe, expect, it, vi } from 'vite-plus/test';

import { Calendar } from '@/components/ui/calendar';
import { renderWithProviders } from '@/test/render-with-providers';

afterEach(cleanup);

const october = new Date(2026, 9, 1);

function dayButton(day: number): HTMLElement {
    return screen.getByRole('button', {
        name: new RegExp(`October ${day}(st|nd|rd|th), 2026`),
    });
}

describe('Calendar', () => {
    it('starts the week on Saturday', () => {
        renderWithProviders(<Calendar mode="single" defaultMonth={october} />);

        const headers = document.querySelectorAll('thead th');

        expect(headers[0].textContent).toBe('Sa');
        expect(headers[6].textContent).toBe('Fr');
    });

    it('moves focus with the arrow keys and selects with Enter', async () => {
        const onSelect = vi.fn();
        renderWithProviders(
            <Calendar mode="single" defaultMonth={october} onSelect={onSelect} />,
        );

        dayButton(10).focus();
        await userEvent.keyboard('{ArrowRight}');
        expect(document.activeElement).toBe(dayButton(11));

        await userEvent.keyboard('{ArrowDown}');
        expect(document.activeElement).toBe(dayButton(18));

        await userEvent.keyboard('{Enter}');
        expect(onSelect).toHaveBeenCalledTimes(1);
        expect((onSelect.mock.calls[0][0] as Date).getDate()).toBe(18);
    });

    it('moves to the next month with Page Down', async () => {
        renderWithProviders(<Calendar mode="single" defaultMonth={october} />);

        dayButton(10).focus();
        await userEvent.keyboard('{PageDown}');

        expect(document.activeElement?.getAttribute('aria-label')).toMatch(
            /November 10/,
        );
    });
});
