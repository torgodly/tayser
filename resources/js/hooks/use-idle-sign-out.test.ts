// @vitest-environment jsdom
import { act, cleanup, renderHook } from '@testing-library/react';
import {
    afterEach,
    beforeEach,
    describe,
    expect,
    it,
    vi,
} from 'vite-plus/test';

import { IDLE_WARNING_MILLISECONDS, useIdleSignOut } from './use-idle-sign-out';

const reload = vi.fn();

vi.mock('@inertiajs/react', () => ({
    router: { reload: () => reload(), on: () => () => undefined },
}));

/** An in-memory BroadcastChannel: every other channel with the same name gets the message at once. */
class FakeChannel {
    static open: FakeChannel[] = [];
    onmessage: ((event: MessageEvent<unknown>) => void) | null = null;

    constructor(public name: string) {
        FakeChannel.open.push(this);
    }

    postMessage(data: unknown) {
        FakeChannel.open
            .filter((channel) => channel !== this && channel.name === this.name)
            .forEach((channel) =>
                channel.onmessage?.(new MessageEvent('message', { data })),
            );
    }

    close() {
        FakeChannel.open = FakeChannel.open.filter(
            (channel) => channel !== this,
        );
    }
}

const TIMEOUT = 15 * 60_000;
const URL = '/bank/session/keep-alive';

/** Another tab of the portal, saying the server saw the session now. */
function otherTabTouches() {
    new FakeChannel('tayser.session').postMessage({ touchedAt: Date.now() });
}

describe('idle sign-out', () => {
    beforeEach(() => {
        vi.useFakeTimers();
        vi.stubGlobal('BroadcastChannel', FakeChannel);
        vi.stubGlobal(
            'fetch',
            vi.fn(() => Promise.resolve(new Response(null, { status: 204 }))),
        );
    });

    afterEach(() => {
        cleanup();
        vi.useRealTimers();
        vi.unstubAllGlobals();
        FakeChannel.open = [];
        reload.mockReset();
    });

    it('sends at most one keep-alive per minute while the user types', () => {
        renderHook(() => useIdleSignOut(15, URL));

        for (let second = 0; second < 150; second++) {
            vi.advanceTimersByTime(1_000);
            window.dispatchEvent(new KeyboardEvent('keydown'));
        }

        expect(fetch).toHaveBeenCalledTimes(2);
        expect(fetch).toHaveBeenCalledWith(
            URL,
            expect.objectContaining({ method: 'POST' }),
        );
        expect(reload).not.toHaveBeenCalled();
    });

    it('warns two minutes ahead, then reloads at the timeout, sending nothing', () => {
        const { result } = renderHook(() => useIdleSignOut(15, URL));
        const end = Date.now() + TIMEOUT;

        act(() => {
            vi.advanceTimersByTime(TIMEOUT - IDLE_WARNING_MILLISECONDS - 1);
        });
        expect(result.current.endsAt).toBeNull();

        act(() => {
            vi.advanceTimersByTime(1);
        });
        expect(result.current.endsAt).toBe(end);

        act(() => {
            vi.advanceTimersByTime(IDLE_WARNING_MILLISECONDS + 5_000);
        });
        expect(reload).toHaveBeenCalledTimes(1);
        expect(fetch).not.toHaveBeenCalled();
    });

    it('ignores passive activity while warning; «stay» sends the keep-alive and restarts the clock', () => {
        const { result } = renderHook(() => useIdleSignOut(15, URL));
        act(() => {
            vi.advanceTimersByTime(TIMEOUT - IDLE_WARNING_MILLISECONDS);
        });

        window.dispatchEvent(new Event('scroll'));
        expect(fetch).not.toHaveBeenCalled();
        expect(result.current.endsAt).not.toBeNull();

        act(() => result.current.stayActive());
        expect(fetch).toHaveBeenCalledTimes(1);
        expect(result.current.endsAt).toBeNull();

        act(() => {
            vi.advanceTimersByTime(TIMEOUT - 1);
        });
        expect(reload).not.toHaveBeenCalled();
    });

    it('keeps this tab open while another tab is in use, and closes its warning', () => {
        const { result } = renderHook(() => useIdleSignOut(15, URL));
        act(() => {
            vi.advanceTimersByTime(TIMEOUT - IDLE_WARNING_MILLISECONDS);
        });
        expect(result.current.endsAt).not.toBeNull();

        act(() => otherTabTouches());
        expect(result.current.endsAt).toBeNull();

        act(() => {
            vi.advanceTimersByTime(TIMEOUT - IDLE_WARNING_MILLISECONDS - 1);
        });
        expect(result.current.endsAt).toBeNull();
        expect(reload).not.toHaveBeenCalled();
    });

    it('tells the other tabs when it sends a keep-alive', () => {
        const heard = vi.fn();
        const listener = new FakeChannel('tayser.session');
        listener.onmessage = (event) => heard(event.data);
        renderHook(() => useIdleSignOut(15, URL));

        vi.advanceTimersByTime(60_000);
        window.dispatchEvent(new KeyboardEvent('keydown'));

        expect(heard).toHaveBeenCalledWith({ touchedAt: Date.now() });
    });

    it('falls back to the storage event without BroadcastChannel', () => {
        vi.stubGlobal('BroadcastChannel', undefined);
        const { result } = renderHook(() => useIdleSignOut(15, URL));
        act(() => {
            vi.advanceTimersByTime(TIMEOUT - IDLE_WARNING_MILLISECONDS);
        });

        act(() => {
            window.dispatchEvent(
                new StorageEvent('storage', {
                    key: 'tayser.session',
                    newValue: JSON.stringify({ touchedAt: Date.now() }),
                }),
            );
        });

        expect(result.current.endsAt).toBeNull();
    });
});
