// @vitest-environment jsdom
import { cleanup, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import type { ReactNode } from 'react';
import { afterEach, describe, expect, it, vi } from 'vite-plus/test';

import { renderWithProviders } from '@/test/render-with-providers';

import handover from '../../../../lang/frontend/en/handover.json';
import { HandoverRefusalStep } from './handover-refusal-step';

vi.mock('@inertiajs/react', () => ({
    Link: ({
        href,
        children,
        className,
    }: {
        href: string;
        children: ReactNode;
        className?: string;
    }) => (
        <a href={href} className={className}>
            {children}
        </a>
    ),
}));

vi.mock('@/routes/merchant', () => ({
    default: {
        help: { url: () => '/merchant/help' },
        orders: { url: () => '/merchant/orders' },
    },
}));

afterEach(cleanup);

const render = (
    reason: string,
    details: Record<string, number | string>,
    onRetry = vi.fn(),
    onClose = vi.fn(),
) => {
    renderWithProviders(
        <HandoverRefusalStep
            refusal={{ reason, message: 'Not ready.', details }}
            onRetry={onRetry}
            onClose={onClose}
        />,
        { handover },
    );

    return { onRetry, onClose };
};

describe('HandoverRefusalStep', () => {
    it('says how many attempts are left after a wrong code and goes back to entry', async () => {
        const { onRetry } = render('code_invalid', { attempts: 2 });

        expect(screen.getByText('The code does not match')).toBeTruthy();
        expect(screen.getByText(/2 attempts left/)).toBeTruthy();

        await userEvent.click(
            screen.getByRole('button', { name: 'Scan again' }),
        );
        expect(onRetry).toHaveBeenCalledOnce();
    });

    it('shows the lock with its minutes and the way to support', () => {
        render('code_locked', { minutes: 12 });

        expect(
            screen.getByText('The order is locked for 12 minutes'),
        ).toBeTruthy();
        expect(
            screen
                .getByRole('link', { name: 'Contact support' })
                .getAttribute('href'),
        ).toBe('/merchant/help');
    });

    it("names the branch of another branch's order", async () => {
        const { onClose } = render('other_branch', { branch: 'Dahra branch' });

        expect(screen.getByText('Order of another branch')).toBeTruthy();
        expect(screen.getAllByText(/Dahra branch/).length).toBeGreaterThan(0);

        await userEvent.click(screen.getByRole('button', { name: 'OK' }));
        expect(onClose).toHaveBeenCalledOnce();
    });

    it('shows the server message when the order cannot be handed over', () => {
        render('not_handoverable', {});

        expect(screen.getByText('Not ready.')).toBeTruthy();
    });
});
