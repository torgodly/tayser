// @vitest-environment jsdom
import { cleanup, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, describe, expect, it } from 'vite-plus/test';

import { NewPasswordFields } from '@/features/auth/new-password-fields';
import { renderWithProviders } from '@/test/render-with-providers';

afterEach(cleanup);

function rule(name: RegExp): HTMLElement {
    return screen.getByText(name).closest('li') as HTMLElement;
}

describe('NewPasswordFields', () => {
    it('ticks the length and match rules as the user types', async () => {
        const user = userEvent.setup();
        renderWithProviders(
            <NewPasswordFields
                passwordLabel="New password"
                confirmationLabel="Again"
            />,
        );

        expect(rule(/At least 12 characters/).textContent).toContain(
            'not met yet',
        );

        await user.type(screen.getByLabelText('New password'), 'short');
        expect(rule(/At least 12 characters/).textContent).toContain(
            'not met yet',
        );

        await user.type(screen.getByLabelText('New password'), '-and-longer');
        expect(rule(/At least 12 characters/).textContent).not.toContain(
            'not met yet',
        );
        expect(rule(/Both passwords match/).textContent).toContain(
            'not met yet',
        );

        await user.type(screen.getByLabelText('Again'), 'short-and-longer');
        expect(rule(/Both passwords match/).textContent).not.toContain(
            'not met yet',
        );
    });

    it('shows or hides the password with the view toggle', async () => {
        const user = userEvent.setup();
        renderWithProviders(
            <NewPasswordFields
                passwordLabel="New password"
                confirmationLabel="Again"
            />,
        );
        const input = screen.getByLabelText('New password');

        expect(input.getAttribute('type')).toBe('password');
        await user.click(
            screen.getAllByRole('button', {
                name: 'Show password',
            })[0] as HTMLElement,
        );
        expect(input.getAttribute('type')).toBe('text');
    });
});
