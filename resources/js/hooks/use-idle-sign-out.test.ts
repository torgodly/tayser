// @vitest-environment jsdom
import { renderHook } from '@testing-library/react';
import {
    afterEach,
    beforeEach,
    describe,
    expect,
    it,
    vi,
} from 'vite-plus/test';

import { useIdleSignOut } from './use-idle-sign-out';

const reload = vi.fn();

vi.mock('@inertiajs/react', () => ({ router: { reload: () => reload() } }));

describe('idle sign-out', () => {
    beforeEach(() => {
        vi.useFakeTimers();
        vi.stubGlobal(
            'fetch',
            vi.fn(() => Promise.resolve(new Response(null, { status: 204 }))),
        );
    });

    afterEach(() => {
        vi.useRealTimers();
        vi.unstubAllGlobals();
        reload.mockReset();
    });

    it('sends at most one keep-alive per minute while the user types', () => {
        renderHook(() => useIdleSignOut(15, '/bank/session/keep-alive'));

        for (let second = 0; second < 150; second++) {
            vi.advanceTimersByTime(1_000);
            window.dispatchEvent(new KeyboardEvent('keydown'));
        }

        expect(fetch).toHaveBeenCalledTimes(2);
        expect(fetch).toHaveBeenCalledWith(
            '/bank/session/keep-alive',
            expect.objectContaining({ method: 'POST' }),
        );
        expect(reload).not.toHaveBeenCalled();
    });

    it('reloads after the timeout without activity, and sends nothing', () => {
        renderHook(() => useIdleSignOut(15, '/bank/session/keep-alive'));

        vi.advanceTimersByTime(15 * 60_000 + 5_000);

        expect(reload).toHaveBeenCalledTimes(1);
        expect(fetch).not.toHaveBeenCalled();
    });
});
