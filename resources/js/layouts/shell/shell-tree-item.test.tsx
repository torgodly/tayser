// @vitest-environment jsdom
import { cleanup, screen } from '@testing-library/react';
import type { ComponentProps } from 'react';
import { afterEach, describe, expect, it, vi } from 'vite-plus/test';

import { sampleShells } from '@/features/kit-preview/lib/sample-shell';
import { ShellProvider } from '@/layouts/shell/shell-context';
import { ShellTreeItem } from '@/layouts/shell/shell-tree-item';
import { renderWithProviders } from '@/test/render-with-providers';

vi.mock('@inertiajs/react', () => ({
    Link: ({ href, ...props }: ComponentProps<'a'>) => (
        <a href={href} {...props} />
    ),
}));

afterEach(cleanup);

function renderItem(count: number) {
    const sample = sampleShells.bank;

    return renderWithProviders(
        <ShellProvider
            value={{
                portal: 'bank',
                shell: sample.shell,
                user: sample.user,
                counts: { ...sample.counts, items: { activations: count } },
                homeUrl: '/bank',
                logoutUrl: '/bank/logout',
                openSearch: () => undefined,
                requestSignOut: () => undefined,
                createNew: () => undefined,
                createRequest: 0,
            }}
        >
            <ShellTreeItem
                item={{
                    key: 'activations',
                    href: '/bank/activations',
                    current: true,
                }}
            />
        </ShellProvider>,
    );
}

describe('ShellTreeItem', () => {
    it('shows a count pill', () => {
        renderItem(14);

        expect(screen.getByRole('link').textContent).toContain('14');
    });

    it('caps a large count at 99+', () => {
        renderItem(12_345);

        expect(screen.getByText('99+')).toBeTruthy();
        expect(screen.getByRole('link').textContent).not.toContain('12');
    });

    it('marks the current page and holds the roving Tab stop', () => {
        renderItem(0);

        const link = screen.getByRole('link');
        expect(link.getAttribute('aria-current')).toBe('page');
        expect(link.hasAttribute('data-roving-active')).toBe(true);
    });
});
