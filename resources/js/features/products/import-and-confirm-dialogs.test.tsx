// @vitest-environment jsdom
import { cleanup, screen } from '@testing-library/react';
import { afterEach, describe, expect, it, vi } from 'vite-plus/test';

import { renderWithProviders } from '@/test/render-with-providers';

import products from '../../../../lang/frontend/en/products.json';
import { BulkHideDialog } from './bulk-hide-dialog';
import { ImpactDialog } from './impact-dialog';
import { ImportFileRow } from './import/import-file-row';

afterEach(cleanup);

const file = new File(['x'.repeat(2048)], 'products.xlsx');

describe('ImportFileRow', () => {
    it('shows the success check for a readable file', () => {
        const { container } = renderWithProviders(
            <ImportFileRow
                file={file}
                count={{ rows: 5, failure_reason: null, failure: null }}
                counting={false}
                onReplace={() => undefined}
            />,
            { products },
        );

        expect(container.querySelector('.text-icon-brand')).not.toBeNull();
        expect(container.querySelector('.text-icon-destructive')).toBeNull();
    });

    it('shows the danger mark, not the success check, for a file the import refuses', () => {
        const { container } = renderWithProviders(
            <ImportFileRow
                file={file}
                count={{
                    rows: 0,
                    failure_reason: 'columns_changed',
                    failure: 'The columns changed',
                }}
                counting={false}
                onReplace={() => undefined}
            />,
            { products },
        );

        expect(
            container.querySelector('.text-icon-destructive'),
        ).not.toBeNull();
        expect(container.querySelector('.text-icon-brand')).toBeNull();
        expect(screen.getByText('The columns changed')).toBeTruthy();
    });
});

describe('confirmations', () => {
    it('keeps the impact dialog an alertdialog with a danger action', () => {
        renderWithProviders(
            <ImpactDialog
                title="Archive?"
                description="It leaves the store."
                rows={[]}
                confirmLabel="Archive"
                cancelLabel="Back"
                processing={false}
                onConfirm={vi.fn()}
                onClose={vi.fn()}
            />,
        );

        expect(screen.getByRole('alertdialog')).toBeTruthy();
        expect(
            screen.getByRole('button', { name: 'Archive' }).className,
        ).toContain('bg-destructive');
    });

    it('asks to hide in the impact dialog with the brand (non-danger) action', () => {
        renderWithProviders(
            <BulkHideDialog
                publicIds={['a', 'b']}
                names={['A', 'B']}
                onClose={vi.fn()}
            />,
            { products },
        );

        const confirm = screen.getByRole('button', {
            name: products.bulk.hide,
        });

        expect(screen.getByRole('alertdialog')).toBeTruthy();
        expect(confirm.className).toContain('bg-primary');
        expect(confirm.className).not.toContain('bg-destructive');
        expect(screen.getByText(products.bulk.hide_rows.bundles)).toBeTruthy();
    });
});
