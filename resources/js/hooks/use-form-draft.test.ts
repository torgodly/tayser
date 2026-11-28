// @vitest-environment jsdom
import { renderHook } from '@testing-library/react';
import { afterEach, describe, expect, it } from 'vite-plus/test';

import { draftable, readFormDraft, useSaveFormDraft } from './use-form-draft';

afterEach(() => window.sessionStorage.clear());

describe('form drafts', () => {
    it('never keeps passwords or one-time codes', () => {
        expect(
            draftable({ name: 'Nabil', password: 'secret', code: '123456' }, [
                'name',
                'password',
                'code',
            ]),
        ).toEqual({ name: 'Nabil' });
    });

    it('keeps only allow-listed fields and never restricted personal data', () => {
        expect(
            draftable(
                {
                    name: 'Nabil',
                    note: 'x',
                    national_id: '119900123456',
                    salary: 2400,
                    iban: 'LY83',
                    account_number: '5678',
                },
                ['name', 'national_id', 'salary', 'iban', 'account_number'],
            ),
        ).toEqual({ name: 'Nabil' });
    });

    it('restores a saved draft over the defaults and clears it', () => {
        const { result } = renderHook(() =>
            useSaveFormDraft('invite', { name: 'Nabil', password: 'x' }, [
                'name',
            ]),
        );

        expect(
            readFormDraft('invite', { name: '', branch: 'main' }, ['name']),
        ).toEqual({
            name: 'Nabil',
            branch: 'main',
        });

        result.current();
        expect(readFormDraft('invite', { name: '' }, ['name'])).toEqual({
            name: '',
        });
    });

    it('falls back to the defaults on a corrupt draft', () => {
        window.sessionStorage.setItem('tayser.draft.broken', '{not json');

        expect(readFormDraft('broken', { name: 'x' }, ['name'])).toEqual({
            name: 'x',
        });
    });
});
