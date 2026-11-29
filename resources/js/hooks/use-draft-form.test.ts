// @vitest-environment jsdom
import { act, cleanup, renderHook } from '@testing-library/react';
import { afterEach, describe, expect, it } from 'vite-plus/test';

import { useDraftForm } from './use-draft-form';

afterEach(() => {
    cleanup();
    window.sessionStorage.clear();
});

const defaults = { note: '', otp: '' };
const fields = ['note', 'otp'] as const;

describe('useDraftForm', () => {
    it('brings unsaved input back after the page is left (an idle sign-out) and opened again', () => {
        const first = renderHook(() =>
            useDraftForm('order-note', defaults, fields),
        );
        act(() => {
            first.result.current.form.setData('note', 'Deliver after 5 pm');
            first.result.current.form.setData('otp', '123456');
        });
        first.unmount();

        const again = renderHook(() =>
            useDraftForm('order-note', defaults, fields),
        );

        expect(again.result.current.form.data).toEqual({
            note: 'Deliver after 5 pm',
            otp: '',
        });
    });

    it('forgets the draft after a successful submit', () => {
        const first = renderHook(() =>
            useDraftForm('order-note', defaults, fields),
        );
        act(() => first.result.current.form.setData('note', 'Sent'));
        first.result.current.clearDraft();
        first.unmount();

        const again = renderHook(() =>
            useDraftForm('order-note', defaults, fields),
        );

        expect(again.result.current.form.data.note).toBe('');
    });
});
