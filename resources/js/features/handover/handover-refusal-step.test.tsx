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
    usePage: () => ({
        props: { shell: { context: { branch: 'فرع قرجي' } } },
    }),
}));

vi.mock('@/routes/merchant', () => ({
    default: {
        help: { url: () => '/merchant/help' },
        orders: { url: () => '/merchant/orders' },
    },
}));

afterEach(cleanup);

const render = (reason: string, details: Record<string, number | string>) => {
    const handlers = {
        onRetry: vi.fn(),
        onScan: vi.fn(),
        onTransfer: vi.fn(),
        onClose: vi.fn(),
    };
    renderWithProviders(
        <HandoverRefusalStep
            refusal={{ reason, message: 'Not ready.', details }}
            processing={false}
            {...handlers}
        />,
        { handover },
    );

    return handlers;
};

describe('HandoverRefusalStep', () => {
    it('says how many attempts are left after a wrong code; scanning again opens the camera', async () => {
        const { onScan, onRetry } = render('code_invalid', { attempts: 2 });

        expect(screen.getByText('The code does not match')).toBeTruthy();
        expect(screen.getByText(/2 attempts left/)).toBeTruthy();

        await userEvent.click(
            screen.getByRole('button', { name: 'Scan again' }),
        );
        await userEvent.click(
            screen.getByRole('button', { name: 'Enter manually' }),
        );
        expect(onScan).toHaveBeenCalledOnce();
        expect(onRetry).toHaveBeenCalledOnce();
    });

    it('shows the lock with its minutes, the order and the way to support', () => {
        render('code_locked', { minutes: 15, reference: 'TS-10477' });

        expect(
            screen.getByText('The order is locked for 15 minutes'),
        ).toBeTruthy();
        expect(screen.getByText(/order TS-10477 is locked/)).toBeTruthy();
        expect(
            screen
                .getByRole('link', { name: 'Contact support' })
                .getAttribute('href'),
        ).toBe('/merchant/help');
    });

    it("offers to move another branch's order here (M07)", async () => {
        const { onTransfer } = render('other_branch', {
            branch: 'Dahra branch',
            reference: 'TS-10477',
            product: 'Lenovo IdeaPad 3',
        });

        expect(screen.getByText('Order of another branch')).toBeTruthy();
        expect(screen.getByText('TS-10477')).toBeTruthy();
        expect(screen.getByText('Lenovo IdeaPad 3')).toBeTruthy();

        await userEvent.click(
            screen.getByRole('button', { name: 'Move the order to قرجي' }),
        );
        expect(onTransfer).toHaveBeenCalledOnce();
    });

    it('only closes when the other branch is not named', async () => {
        const { onClose, onTransfer } = render('other_branch_unnamed', {});

        await userEvent.click(screen.getByRole('button', { name: 'OK' }));
        expect(onClose).toHaveBeenCalledOnce();
        expect(onTransfer).not.toHaveBeenCalled();
    });

    it('shows «تعذّر التسليم» with the order and its status when the order cannot be handed over', () => {
        render('not_handoverable', {
            status: 'Preparing',
            reference: 'TS-10480',
            product: 'Galaxy A55',
        });

        expect(screen.getByRole('heading', { name: 'Preparing' })).toBeTruthy();
        expect(screen.getByText('TS-10480')).toBeTruthy();
        expect(screen.getByText('Not ready.')).toBeTruthy();
    });
});
