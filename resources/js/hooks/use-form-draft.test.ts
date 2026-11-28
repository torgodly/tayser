// @vitest-environment jsdom
import { renderHook } from '@testing-library/react';
import { afterEach, describe, expect, it } from 'vite-plus/test';

import { draftable, readFormDraft, useSaveFormDraft } from './use-form-draft';

afterEach(() => window.sessionStorage.clear());

describe('form drafts', () => {
    it('never keeps passwords or one-time codes', () => {
        expect(
            draftable({ name: 'Nabil', password: 'secret', code: '123456' }),
        ).toEqual({ name: 'Nabil' });
    });

    it('restores a saved draft over the defaults and clears it', () => {
        const { result } = renderHook(() =>
            useSaveFormDraft('invite', { name: 'Nabil', password: 'x' }),
        );

        expect(readFormDraft('invite', { name: '', branch: 'main' })).toEqual({
            name: 'Nabil',
            branch: 'main',
        });

        result.current();
        expect(readFormDraft('invite', { name: '' })).toEqual({ name: '' });
    });

    it('falls back to the defaults on a corrupt draft', () => {
        window.sessionStorage.setItem('tayser.draft.broken', '{not json');

        expect(readFormDraft('broken', { name: 'x' })).toEqual({ name: 'x' });
    });
});
