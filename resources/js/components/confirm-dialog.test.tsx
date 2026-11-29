// @vitest-environment jsdom
import { cleanup, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, describe, expect, it, vi } from 'vite-plus/test';

import { ConfirmDialog } from '@/components/confirm-dialog';
import { Button } from '@/components/ui/button';
import { renderWithProviders } from '@/test/render-with-providers';

afterEach(cleanup);

function renderReject(onConfirm: (reason: string | null) => void) {
    renderWithProviders(
        <ConfirmDialog
            trigger={<Button>Reject</Button>}
            tone="danger"
            title="Reject Salem's order?"
            description="The customer is told the reason."
            confirmLabel="Reject order"
            cancelLabel="Back"
            reason={{
                label: 'Reason',
                minLength: 10,
                error: 'Write at least 10 characters.',
            }}
            onConfirm={onConfirm}
        />,
    );
}

describe('ConfirmDialog', () => {
    it('opens as an alert dialog with focus on the safe action', async () => {
        renderReject(vi.fn());
        await userEvent.click(screen.getByRole('button', { name: 'Reject' }));

        expect(
            await screen.findByRole('alertdialog', {
                name: "Reject Salem's order?",
            }),
        ).toBeTruthy();
        expect(document.activeElement).toBe(
            screen.getByRole('button', { name: 'Back' }),
        );
    });

    it('refuses a missing or short reason and says why', async () => {
        const onConfirm = vi.fn();
        renderReject(onConfirm);
        await userEvent.click(screen.getByRole('button', { name: 'Reject' }));

        await userEvent.click(
            await screen.findByRole('button', { name: 'Reject order' }),
        );
        expect(onConfirm).not.toHaveBeenCalled();
        expect(screen.getByText('Write at least 10 characters.')).toBeTruthy();
        expect(
            screen.getByLabelText(/Reason/).getAttribute('aria-invalid'),
        ).toBe('true');

        await userEvent.type(screen.getByLabelText(/Reason/), 'too short');
        await userEvent.click(
            screen.getByRole('button', { name: 'Reject order' }),
        );
        expect(onConfirm).not.toHaveBeenCalled();
    });

    it('confirms with the trimmed reason once it is long enough', async () => {
        const onConfirm = vi.fn();
        renderReject(onConfirm);
        await userEvent.click(screen.getByRole('button', { name: 'Reject' }));

        await userEvent.type(
            await screen.findByLabelText(/Reason/),
            '  Out of stock at the branch  ',
        );
        await userEvent.click(
            screen.getByRole('button', { name: 'Reject order' }),
        );

        expect(onConfirm).toHaveBeenCalledWith('Out of stock at the branch');
    });

    it('passes null when no reason is asked', async () => {
        const onConfirm = vi.fn();
        renderWithProviders(
            <ConfirmDialog
                trigger={<Button>Accept</Button>}
                title="Accept?"
                description="d"
                confirmLabel="Accept order"
                cancelLabel="Back"
                onConfirm={onConfirm}
            />,
        );
        await userEvent.click(screen.getByRole('button', { name: 'Accept' }));
        await userEvent.click(
            await screen.findByRole('button', { name: 'Accept order' }),
        );

        expect(onConfirm).toHaveBeenCalledWith(null);
    });
});
