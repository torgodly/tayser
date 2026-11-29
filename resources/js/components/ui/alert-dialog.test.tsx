// @vitest-environment jsdom
import { cleanup, screen, waitFor } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, describe, expect, it, vi } from 'vite-plus/test';

import {
    AlertDialog,
    AlertDialogCancel,
    AlertDialogClose,
    AlertDialogContent,
    AlertDialogTitle,
    AlertDialogTrigger,
} from '@/components/ui/alert-dialog';
import { Button } from '@/components/ui/button';
import { renderWithProviders } from '@/test/render-with-providers';

afterEach(cleanup);

function renderCancelOrder(onConfirm = vi.fn()) {
    renderWithProviders(
        <>
            <main>
                <AlertDialog>
                    <AlertDialogTrigger render={<Button />}>
                        Cancel order
                    </AlertDialogTrigger>
                    <AlertDialogContent>
                        <AlertDialogTitle>Cancel this order?</AlertDialogTitle>
                        <AlertDialogClose
                            render={
                                <Button
                                    variant="destructive"
                                    onClick={onConfirm}
                                />
                            }
                        >
                            Yes, cancel it
                        </AlertDialogClose>
                        <AlertDialogCancel>Keep order</AlertDialogCancel>
                    </AlertDialogContent>
                </AlertDialog>
            </main>
        </>,
    );

    return onConfirm;
}

describe('AlertDialog', () => {
    it('opens as a modal alertdialog with focus on the safe action', async () => {
        renderCancelOrder();

        await userEvent.click(
            screen.getByRole('button', { name: 'Cancel order' }),
        );

        const dialog = await screen.findByRole('alertdialog', {
            name: 'Cancel this order?',
        });
        expect(dialog.getAttribute('aria-modal')).toBe('true');
        await waitFor(() =>
            expect(document.activeElement).toBe(
                screen.getByRole('button', { name: 'Keep order' }),
            ),
        );
    });

    it('does not confirm when Enter is pressed right after opening', async () => {
        const onConfirm = renderCancelOrder();

        await userEvent.click(
            screen.getByRole('button', { name: 'Cancel order' }),
        );
        await screen.findByRole('alertdialog');
        await waitFor(() =>
            expect(document.activeElement?.textContent).toBe('Keep order'),
        );
        await userEvent.keyboard('{Enter}');

        expect(onConfirm).not.toHaveBeenCalled();
    });

    it('makes the page behind it inert while open', async () => {
        renderCancelOrder();

        await userEvent.click(
            screen.getByRole('button', { name: 'Cancel order' }),
        );
        await screen.findByRole('alertdialog');

        expect(
            document.querySelector('main')?.closest('[inert]'),
        ).not.toBeNull();
    });
});
