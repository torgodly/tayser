// @vitest-environment jsdom
import { cleanup, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, describe, expect, it, vi } from 'vite-plus/test';

import {
    InputOTP,
    InputOTPGroup,
    InputOTPSlot,
} from '@/components/ui/input-otp';
import { renderWithProviders } from '@/test/render-with-providers';

afterEach(cleanup);

function renderOtp(onComplete = vi.fn()) {
    renderWithProviders(
        <InputOTP
            maxLength={4}
            aria-label="Code"
            onComplete={onComplete}
            pushPasswordManagerStrategy="none"
        >
            <InputOTPGroup>
                {[0, 1, 2, 3].map((index) => (
                    <InputOTPSlot key={index} index={index} />
                ))}
            </InputOTPGroup>
        </InputOTP>,
    );

    return onComplete;
}

describe('InputOTP', () => {
    it('fills one slot per digit and completes with the full code', async () => {
        const onComplete = renderOtp();

        await userEvent.click(screen.getByRole('textbox', { name: 'Code' }));
        await userEvent.keyboard('1234');

        const slots = document.querySelectorAll('[data-slot=input-otp-slot]');
        expect(Array.from(slots, (slot) => slot.textContent)).toEqual([
            '1',
            '2',
            '3',
            '4',
        ]);
        expect(onComplete).toHaveBeenCalledWith('1234');
    });

    it('ignores letters because the code is numeric', async () => {
        renderOtp();
        const input = screen.getByRole('textbox', { name: 'Code' });

        await userEvent.click(input);
        await userEvent.keyboard('a1b');

        expect((input as HTMLInputElement).value).toBe('1');
    });

    it('keeps the digits left to right in every language', () => {
        renderOtp();

        expect(
            document
                .querySelector('[data-slot=input-otp-group]')
                ?.getAttribute('dir'),
        ).toBe('ltr');
    });
});
