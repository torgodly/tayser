// @vitest-environment jsdom
import { act, cleanup, screen, waitFor } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, describe, expect, it, vi } from 'vite-plus/test';

import { REVEAL_SECONDS, SensitiveValue } from '@/components/sensitive-value';
import { renderWithProviders } from '@/test/render-with-providers';

afterEach(() => {
    cleanup();
    vi.useRealTimers();
});

describe('SensitiveValue', () => {
    it('asks for a reason, reveals the value with a five-minute countdown, then masks it again', async () => {
        vi.useFakeTimers({ shouldAdvanceTime: true });
        const user = userEvent.setup({ advanceTimers: vi.advanceTimersByTime });
        const onReveal = vi.fn(() => Promise.resolve('119920014410'));
        renderWithProviders(
            <SensitiveValue
                label="national ID"
                masked="1199 •••• 4410"
                onReveal={onReveal}
            />,
        );

        expect(screen.getByText('1199 •••• 4410')).toBeTruthy();
        await user.click(screen.getByRole('button', { name: 'Show' }));

        expect(
            await screen.findByRole('alertdialog', {
                name: 'Show the national ID?',
            }),
        ).toBeTruthy();
        await user.type(
            screen.getByLabelText(/Reason for showing it/),
            'Customer called about a deduction',
        );
        await user.click(
            screen.getByRole('button', { name: 'Show for 5 minutes' }),
        );

        expect(onReveal).toHaveBeenCalledWith(
            'Customer called about a deduction',
        );
        expect(await screen.findByText('119920014410')).toBeTruthy();
        expect(screen.getByRole('timer').textContent).toBe('Hides in 5:00');

        await act(async () => vi.advanceTimersByTime(60_000));
        expect(screen.getByRole('timer').textContent).toBe('Hides in 4:00');

        await act(async () =>
            vi.advanceTimersByTime((REVEAL_SECONDS - 60) * 1000),
        );
        expect(screen.queryByText('119920014410')).toBeNull();
        expect(screen.getByText('1199 •••• 4410')).toBeTruthy();
    });

    it('does not call the server without a long enough reason', async () => {
        const onReveal = vi.fn(() => Promise.resolve('x'));
        renderWithProviders(
            <SensitiveValue
                label="salary"
                masked="•,••• LYD"
                onReveal={onReveal}
                minReasonLength={10}
            />,
        );

        await userEvent.click(screen.getByRole('button', { name: 'Show' }));
        await userEvent.click(
            await screen.findByRole('button', { name: 'Show for 5 minutes' }),
        );

        expect(onReveal).not.toHaveBeenCalled();
        expect(
            screen.getByText('Write a reason of at least 10 characters.'),
        ).toBeTruthy();
    });

    it('hides the value early', async () => {
        renderWithProviders(
            <SensitiveValue
                label="salary"
                masked="•,••• LYD"
                onReveal={() => Promise.resolve('2,400.00 LYD')}
            />,
        );

        await userEvent.click(screen.getByRole('button', { name: 'Show' }));
        await userEvent.type(
            await screen.findByLabelText(/Reason for showing it/),
            'Salary mismatch review',
        );
        await userEvent.click(
            screen.getByRole('button', { name: 'Show for 5 minutes' }),
        );
        await userEvent.click(
            await screen.findByRole('button', { name: 'Hide' }),
        );

        expect(screen.getByText('•,••• LYD')).toBeTruthy();
    });

    it('announces the reveal and moves focus to «Hide»', async () => {
        const user = userEvent.setup();
        renderWithProviders(
            <SensitiveValue
                label="salary"
                masked="•,••• LYD"
                onReveal={() => Promise.resolve('2,400.00 LYD')}
            />,
        );

        await user.click(screen.getByRole('button', { name: 'Show' }));
        await user.type(
            await screen.findByLabelText(/Reason for showing it/),
            'Salary mismatch review',
        );
        await user.click(
            screen.getByRole('button', { name: 'Show for 5 minutes' }),
        );

        expect(await screen.findByText('2,400.00 LYD')).toBeTruthy();
        expect(screen.getByRole('status').textContent).toBe(
            'salary shown for 5 minutes',
        );
        await waitFor(() =>
            expect(document.activeElement).toBe(
                screen.getByRole('button', { name: 'Hide' }),
            ),
        );
    });

    it('announces the automatic re-mask and returns focus to «Show»', async () => {
        vi.useFakeTimers({ shouldAdvanceTime: true });
        const user = userEvent.setup({ advanceTimers: vi.advanceTimersByTime });
        renderWithProviders(
            <SensitiveValue
                label="salary"
                masked="•,••• LYD"
                onReveal={() => Promise.resolve('2,400.00 LYD')}
            />,
        );

        await user.click(screen.getByRole('button', { name: 'Show' }));
        await user.type(
            await screen.findByLabelText(/Reason for showing it/),
            'Salary mismatch review',
        );
        await user.click(
            screen.getByRole('button', { name: 'Show for 5 minutes' }),
        );
        await screen.findByText('2,400.00 LYD');
        screen.getByRole('button', { name: 'Hide' }).focus();

        await act(async () => vi.advanceTimersByTime(REVEAL_SECONDS * 1000));

        expect(screen.getByRole('status').textContent).toBe(
            'salary hidden again',
        );
        expect(document.activeElement).toBe(
            screen.getByRole('button', { name: 'Show' }),
        );
        expect(screen.getByText('salary hidden')).toBeTruthy();
    });

    it('keeps the dialog open with an error when the reveal fails', async () => {
        const user = userEvent.setup();
        renderWithProviders(
            <SensitiveValue
                label="salary"
                masked="•,••• LYD"
                onReveal={() => Promise.reject(new Error('500'))}
            />,
        );

        await user.click(screen.getByRole('button', { name: 'Show' }));
        await user.type(
            await screen.findByLabelText(/Reason for showing it/),
            'Salary mismatch review',
        );
        await user.click(
            screen.getByRole('button', { name: 'Show for 5 minutes' }),
        );

        expect((await screen.findByRole('alert')).textContent).toBe(
            "Couldn't show it. Try again.",
        );
        expect(screen.getByRole('alertdialog')).toBeTruthy();
        expect(screen.getByText('•,••• LYD')).toBeTruthy();
    });
});
