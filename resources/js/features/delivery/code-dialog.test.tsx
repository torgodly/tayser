// @vitest-environment jsdom
import { cleanup, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import type { FormEvent, ReactNode } from 'react';
import { afterEach, describe, expect, it, vi } from 'vite-plus/test';

import { renderWithProviders } from '@/test/render-with-providers';

import delivery from '../../../../lang/frontend/en/delivery.json';
import { CodeDialog } from './code-dialog';
import type { DeliveryDetails } from './types';

const sent = vi.fn();

type FormProps = {
    transform: (data: Record<string, string>) => Record<string, string>;
    onBefore: () => boolean;
    className?: string;
    children: (state: {
        processing: boolean;
        errors: Record<string, string>;
    }) => ReactNode;
};

/** Inertia's Form, reduced to what the window relies on: `onBefore` may cancel, `transform` builds the payload. */
vi.mock('@inertiajs/react', () => ({
    Form: ({ transform, onBefore, className, children }: FormProps) => (
        <form
            className={className}
            onSubmit={(event: FormEvent) => {
                event.preventDefault();

                if (onBefore()) {
                    sent(transform({}));
                }
            }}
        >
            {children({ processing: false, errors: {} })}
        </form>
    ),
}));

vi.mock('@/routes/merchant', () => ({
    default: {
        delivery: {
            handover: {
                store: {
                    form: () => ({ action: '/handover', method: 'post' }),
                },
            },
        },
    },
}));

afterEach(() => {
    cleanup();
    sent.mockReset();
});

const order = {
    public_id: 'ord_1',
    reference: 'TS-10528',
    deliveries: [],
} as unknown as DeliveryDetails;

const renderDialog = (length: number) =>
    renderWithProviders(
        <CodeDialog order={order} length={length} onClose={() => {}} />,
        { delivery },
    );

const typeCode = async (digits: string) => {
    await userEvent.click(
        screen.getByRole('textbox', { name: 'Pickup code, 4 to 8 digits' }),
    );
    await userEvent.keyboard(digits);
};

const slots = () => document.querySelectorAll('[data-slot=input-otp-slot]');

describe('CodeDialog', () => {
    it('draws the setting’s slots but sends a 4-digit code issued earlier', async () => {
        renderDialog(6);
        expect(slots()).toHaveLength(6);

        await typeCode('4821');
        await userEvent.click(
            screen.getByRole('button', { name: 'Confirm the handover' }),
        );

        expect(sent).toHaveBeenCalledWith({ code: '4821' });
    });

    it('holds a code shorter than 4 digits', async () => {
        renderDialog(6);

        await typeCode('482');
        await userEvent.click(
            screen.getByRole('button', { name: 'Confirm the handover' }),
        );

        expect(sent).not.toHaveBeenCalled();
    });

    it('grows a slot per extra digit, up to 8', async () => {
        renderDialog(6);

        await typeCode('123456789');

        expect(slots()).toHaveLength(8);
        expect(Array.from(slots(), (slot) => slot.textContent)).toEqual([
            '1',
            '2',
            '3',
            '4',
            '5',
            '6',
            '7',
            '8',
        ]);
        await userEvent.click(
            screen.getByRole('button', { name: 'Confirm the handover' }),
        );
        expect(sent).toHaveBeenCalledWith({ code: '12345678' });
    });
});
