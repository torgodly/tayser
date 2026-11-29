// @vitest-environment jsdom
import { cleanup, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, describe, expect, it, vi } from 'vite-plus/test';

import { Button } from '@/components/ui/button';
import { renderWithProviders } from '@/test/render-with-providers';

afterEach(cleanup);

describe('Button', () => {
    it('runs its action when pressed', async () => {
        const onClick = vi.fn();
        renderWithProviders(<Button onClick={onClick}>Continue</Button>);

        await userEvent.click(screen.getByRole('button', { name: 'Continue' }));

        expect(onClick).toHaveBeenCalledTimes(1);
    });

    it('disables itself, announces busy and shows the spinner while loading', async () => {
        const onClick = vi.fn();
        renderWithProviders(
            <Button loading onClick={onClick}>
                Continue
            </Button>,
        );
        const button = screen.getByRole('button', { name: 'Continue' });

        await userEvent.click(button);

        expect(button).toHaveProperty('disabled', true);
        expect(button.getAttribute('aria-busy')).toBe('true');
        expect(button.hasAttribute('data-loading')).toBe(true);
        expect(button.querySelector('[data-slot=spinner]')).not.toBeNull();
        expect(onClick).not.toHaveBeenCalled();
    });
});
