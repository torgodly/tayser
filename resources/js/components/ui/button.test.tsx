// @vitest-environment jsdom
import { cleanup, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { useState } from 'react';
import { afterEach, describe, expect, it, vi } from 'vite-plus/test';

import { Button } from '@/components/ui/button';
import { renderWithProviders } from '@/test/render-with-providers';

afterEach(cleanup);

/** A form whose submit button starts loading on the first submit, like an Inertia form while processing. */
function SaveForm({ onSubmit }: { onSubmit: () => void }) {
    const [processing, setProcessing] = useState(false);

    return (
        <form
            onSubmit={(event) => {
                event.preventDefault();
                onSubmit();
                setProcessing(true);
            }}
        >
            <Button type="submit" loading={processing}>
                Save
            </Button>
        </form>
    );
}

describe('Button', () => {
    it('runs its action when pressed', async () => {
        const onClick = vi.fn();
        renderWithProviders(<Button onClick={onClick}>Continue</Button>);

        await userEvent.click(screen.getByRole('button', { name: 'Continue' }));

        expect(onClick).toHaveBeenCalledTimes(1);
    });

    it('ignores presses, announces busy and shows the spinner while loading', async () => {
        const onClick = vi.fn();
        renderWithProviders(
            <Button loading onClick={onClick}>
                Continue
            </Button>,
        );
        const button = screen.getByRole('button', { name: 'Continue' });

        await userEvent.click(button);

        expect(button.getAttribute('aria-disabled')).toBe('true');
        expect(button.getAttribute('aria-busy')).toBe('true');
        expect(button.querySelector('[data-slot=spinner]')).not.toBeNull();
        expect(screen.getByRole('status').textContent).toBe('Loading');
        expect(onClick).not.toHaveBeenCalled();
    });

    it('keeps keyboard focus and blocks a second submit while loading', async () => {
        const onSubmit = vi.fn();
        renderWithProviders(<SaveForm onSubmit={onSubmit} />);
        const button = screen.getByRole('button', { name: 'Save' });

        await userEvent.tab();
        await userEvent.keyboard('{Enter}');
        await userEvent.keyboard('{Enter}');
        await userEvent.click(button);

        expect(onSubmit).toHaveBeenCalledTimes(1);
        expect(document.activeElement).toBe(button);
        expect(button.hasAttribute('disabled')).toBe(false);
        expect(button.getAttribute('aria-busy')).toBe('true');
    });

    it('stays natively disabled when disabled, even while loading', () => {
        renderWithProviders(
            <Button disabled loading>
                Save
            </Button>,
        );

        expect(
            screen.getByRole('button', { name: 'Save' }).hasAttribute('disabled'),
        ).toBe(true);
    });
});
