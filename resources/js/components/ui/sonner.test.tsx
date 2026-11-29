// @vitest-environment jsdom
import { act, cleanup, screen } from '@testing-library/react';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vite-plus/test';

import { Toaster, toast } from '@/components/ui/sonner';
import { renderWithProviders } from '@/test/render-with-providers';

beforeEach(() => {
    vi.useFakeTimers();
});

afterEach(() => {
    act(() => toast.dismiss());
    cleanup();
    vi.useRealTimers();
});

describe('toast', () => {
    it('keeps a toast with an action until it is used or closed', () => {
        renderWithProviders(<Toaster />);

        act(() => {
            toast.success('Order number copied', {
                action: { label: 'Undo', onClick: () => undefined },
            });
        });
        act(() => {
            vi.advanceTimersByTime(30_000);
        });

        expect(screen.getByText('Order number copied')).not.toBeNull();
        expect(screen.getByRole('button', { name: 'Undo' })).not.toBeNull();
        expect(screen.getByRole('button', { name: 'Close' })).not.toBeNull();
    });

    it('hides a toast without an action after 4 seconds', () => {
        renderWithProviders(<Toaster />);

        act(() => {
            toast.info('Saved');
        });
        act(() => {
            vi.advanceTimersByTime(100);
        });
        expect(screen.getByText('Saved')).not.toBeNull();
        act(() => {
            vi.advanceTimersByTime(5_000);
        });
        act(() => {
            vi.advanceTimersByTime(1_000);
        });

        expect(screen.queryByText('Saved')).toBeNull();
    });

    it('labels the notification region in the page language', () => {
        renderWithProviders(<Toaster />);

        act(() => {
            toast.info('Saved');
        });

        expect(
            screen.getByRole('region', { name: 'Notifications (Alt+T)' }),
        ).not.toBeNull();
    });
});
