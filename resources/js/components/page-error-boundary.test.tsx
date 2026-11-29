// @vitest-environment jsdom
import { cleanup, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import {
    afterEach,
    beforeEach,
    describe,
    expect,
    it,
    vi,
} from 'vite-plus/test';

import { PageErrorBoundary } from '@/components/page-error-boundary';
import { renderWithProviders } from '@/test/render-with-providers';

let shouldThrow = true;

/** Page content that fails to render while `shouldThrow` is set. */
function FlakyPage() {
    if (shouldThrow) {
        throw new Error('broken page');
    }

    return <p>Orders</p>;
}

beforeEach(() => {
    shouldThrow = true;
    vi.spyOn(console, 'error').mockImplementation(() => undefined);
});

afterEach(() => {
    cleanup();
    vi.restoreAllMocks();
});

describe('PageErrorBoundary', () => {
    it('shows the translated error panel and logs the error when the page fails to render', () => {
        renderWithProviders(
            <PageErrorBoundary resetKey="/orders">
                <FlakyPage />
            </PageErrorBoundary>,
        );

        expect(screen.getByRole('alert').textContent).toContain(
            'Something unexpected went wrong',
        );
        expect(console.error).toHaveBeenCalledWith(
            expect.objectContaining({ message: 'broken page' }),
            expect.anything(),
        );
    });

    it('renders the page again when Retry is pressed', async () => {
        const user = userEvent.setup();
        renderWithProviders(
            <PageErrorBoundary resetKey="/orders">
                <FlakyPage />
            </PageErrorBoundary>,
        );
        shouldThrow = false;

        await user.click(screen.getByRole('button', { name: 'Try again' }));

        expect(screen.getByText('Orders')).not.toBeNull();
    });

    it('clears the error when the user navigates to another page', () => {
        const { rerender } = renderWithProviders(
            <PageErrorBoundary resetKey="/orders">
                <FlakyPage />
            </PageErrorBoundary>,
        );
        shouldThrow = false;

        rerender(
            <PageErrorBoundary resetKey="/customers">
                <FlakyPage />
            </PageErrorBoundary>,
        );

        expect(screen.queryByRole('alert')).toBeNull();
    });
});
