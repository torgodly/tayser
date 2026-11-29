// @vitest-environment jsdom
import { act, renderHook } from '@testing-library/react';
import type { ReactNode } from 'react';
import { I18nextProvider } from 'react-i18next';
import { afterEach, describe, expect, it, vi } from 'vite-plus/test';

import { useDocumentUpload } from '@/features/onboarding/use-document-upload';
import { createI18n } from '@/lib/i18n';

import onboarding from '../../../../lang/frontend/en/onboarding.json';

type Options = { onError: (errors: Record<string, string>) => void };

const post = vi.fn<(url: string, data: unknown, options: Options) => void>();

vi.mock('@inertiajs/react', () => ({
    router: {
        post: (url: string, data: unknown, options: Options) =>
            post(url, data, options),
    },
}));

const route = {
    url: '/merchant/application/documents/lease',
    method: 'post' as const,
};
const wrapper = ({ children }: { children: ReactNode }) => (
    <I18nextProvider i18n={createI18n('en', { onboarding })}>
        {children}
    </I18nextProvider>
);

function file(name: string, type: string, bytes: number): File {
    const blob = new File(['x'], name, { type });
    Object.defineProperty(blob, 'size', { value: bytes });

    return blob;
}

describe('useDocumentUpload', () => {
    afterEach(() => post.mockReset());

    it('refuses a file above 10 MB or of another type before sending anything', () => {
        const { result } = renderHook(() => useDocumentUpload(), { wrapper });

        act(() =>
            result.current.upload(
                'lease',
                route,
                file('big.pdf', 'application/pdf', 11 * 1024 * 1024),
            ),
        );
        expect(result.current.errorFor('lease')).toBe(
            'The file is larger than 10 MB. Retake it or choose a smaller file.',
        );

        act(() =>
            result.current.upload(
                'lease',
                route,
                file('note.txt', 'text/plain', 10),
            ),
        );
        expect(result.current.errorFor('lease')).toBe(
            'Only a PDF, JPG or PNG file is accepted. Choose another file.',
        );
        expect(result.current.errorFor('tax_certificate')).toBeNull();
        expect(post).not.toHaveBeenCalled();
    });

    it('keeps a server refusal on the row that was uploading', () => {
        const { result } = renderHook(() => useDocumentUpload(), { wrapper });

        act(() =>
            result.current.upload(
                'lease',
                route,
                file('ok.pdf', 'application/pdf', 1024),
            ),
        );
        expect(post).toHaveBeenCalledOnce();

        act(() =>
            post.mock.calls[0]?.[2].onError({
                file: 'The file is larger than 10 MB.',
            }),
        );
        expect(result.current.errorFor('lease')).toBe(
            'The file is larger than 10 MB.',
        );
    });
});
