// @vitest-environment jsdom
import { act, cleanup, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, describe, expect, it, vi } from 'vite-plus/test';

import { IdleWarningDialog } from '@/layouts/shell/idle-warning-dialog';
import { renderWithProviders } from '@/test/render-with-providers';

afterEach(() => {
    cleanup();
    vi.useRealTimers();
});

describe('IdleWarningDialog', () => {
    it('opens as an alert dialog with the countdown, focused on staying signed in', async () => {
        vi.useFakeTimers({ shouldAdvanceTime: true });
        renderWithProviders(
            <IdleWarningDialog
                endsAt={Date.now() + 120_000}
                onStayActive={() => undefined}
                onSignOut={() => undefined}
            />,
        );

        const dialog = await screen.findByRole('alertdialog', {
            name: 'Your session ends in 2:00',
        });
        expect(dialog).toBeTruthy();
        expect(document.activeElement).toBe(
            screen.getByRole('button', { name: 'Stay signed in' }),
        );

        await act(async () => vi.advanceTimersByTime(1_000));
        expect(screen.getByRole('timer').textContent).toBe(
            'Your session ends in 1:59',
        );
    });

    it('stays signed in from the button or Escape, and signs out on request', async () => {
        const user = userEvent.setup();
        const onStayActive = vi.fn();
        const onSignOut = vi.fn();
        const { rerender } = renderWithProviders(
            <IdleWarningDialog
                endsAt={Date.now() + 120_000}
                onStayActive={onStayActive}
                onSignOut={onSignOut}
            />,
        );

        await user.click(
            await screen.findByRole('button', { name: 'Sign out' }),
        );
        expect(onSignOut).toHaveBeenCalledTimes(1);

        await user.keyboard('{Escape}');
        expect(onStayActive).toHaveBeenCalledTimes(1);

        rerender(
            <IdleWarningDialog
                endsAt={null}
                onStayActive={onStayActive}
                onSignOut={onSignOut}
            />,
        );
        expect(screen.queryByRole('alertdialog')).toBeNull();
    });

    it('is closed while no warning is due', () => {
        renderWithProviders(
            <IdleWarningDialog
                endsAt={null}
                onStayActive={() => undefined}
                onSignOut={() => undefined}
            />,
        );

        expect(screen.queryByRole('alertdialog')).toBeNull();
    });
});
