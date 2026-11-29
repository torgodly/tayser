// @vitest-environment jsdom
import { cleanup, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, describe, expect, it } from 'vite-plus/test';

import { DateField } from '@/components/date-field';
import { renderWithProviders } from '@/test/render-with-providers';

afterEach(cleanup);

function hidden(container: HTMLElement): HTMLInputElement {
    return container.querySelector(
        'input[name=expires_on]',
    ) as HTMLInputElement;
}

describe('DateField', () => {
    it('shows the saved date in words and submits it as YYYY-MM-DD', () => {
        const { container } = renderWithProviders(
            <DateField
                name="expires_on"
                label="Register expiry"
                defaultValue="2027-03-12"
                fromYear={2026}
                toYear={2040}
            />,
        );

        expect(
            screen.getByRole('button', { name: 'Register expiry' }).textContent,
        ).toBe('March 12, 2027');
        expect(hidden(container).value).toBe('2027-03-12');
    });

    it('picks a day from the calendar with the keyboard-reachable trigger', async () => {
        const user = userEvent.setup();
        const { container } = renderWithProviders(
            <DateField
                name="expires_on"
                label="Register expiry"
                defaultValue="2027-03-12"
                fromYear={2026}
                toYear={2040}
            />,
        );

        await user.click(
            screen.getByRole('button', { name: 'Register expiry' }),
        );
        await user.click(
            await screen.findByRole('button', { name: /March 20th, 2027/ }),
        );

        expect(hidden(container).value).toBe('2027-03-20');
    });

    it('marks the trigger invalid and shows the error', () => {
        renderWithProviders(
            <DateField
                name="expires_on"
                label="Register expiry"
                fromYear={2026}
                toYear={2040}
                error="Choose a date after today."
            />,
        );

        expect(
            screen
                .getByRole('button', { name: 'Register expiry' })
                .getAttribute('aria-invalid'),
        ).toBe('true');
        expect(screen.getByText('Choose a date after today.')).toBeTruthy();
    });
});
