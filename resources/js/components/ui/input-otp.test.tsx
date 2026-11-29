// @vitest-environment jsdom
import { cleanup, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, describe, expect, it, vi } from 'vite-plus/test';

import { Field, FieldError, FieldLabel } from '@/components/ui/field';
import {
    InputOTP,
    InputOTPGroup,
    InputOTPSlot,
} from '@/components/ui/input-otp';
import { describedText } from '@/test/described-text';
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

function codeInput(): HTMLInputElement {
    return screen.getByRole<HTMLInputElement>('textbox', { name: 'Code' });
}

describe('InputOTP', () => {
    it('fills one slot per digit and completes with the full code', async () => {
        const onComplete = renderOtp();

        await userEvent.click(codeInput());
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

        await userEvent.click(codeInput());
        await userEvent.keyboard('a1b');

        expect(codeInput().value).toBe('1');
    });

    it('turns pasted Arabic-Indic digits into Latin digits', async () => {
        const onComplete = renderOtp();

        await userEvent.click(codeInput());
        await userEvent.paste('١٢٣٤');

        expect(codeInput().value).toBe('1234');
        expect(onComplete).toHaveBeenCalledWith('1234');
    });

    it('drops spaces from a pasted code', async () => {
        renderOtp();

        await userEvent.click(codeInput());
        await userEvent.paste(' 12 34 ');

        expect(codeInput().value).toBe('1234');
    });

    it('stores typed Arabic-Indic digits as Latin digits', async () => {
        renderOtp();

        await userEvent.click(codeInput());
        await userEvent.keyboard('٥٦');

        expect(codeInput().value).toBe('56');
    });

    it('runs the digits and its hidden input left to right in every language', () => {
        renderOtp();

        expect(
            document
                .querySelector('[data-slot=input-otp-group]')
                ?.getAttribute('dir'),
        ).toBe('ltr');
        expect(codeInput().getAttribute('dir')).toBe('ltr');
    });

    it('is labelled, described, invalid and required through Field', () => {
        renderWithProviders(
            <Field required invalid>
                <FieldLabel>Code</FieldLabel>
                <InputOTP maxLength={4} pushPasswordManagerStrategy="none">
                    <InputOTPGroup>
                        <InputOTPSlot index={0} />
                    </InputOTPGroup>
                </InputOTP>
                <FieldError>Enter the 4 digits</FieldError>
            </Field>,
        );
        const input = screen.getByRole('textbox', { name: /Code/ });

        expect(describedText(input)).toBe('Enter the 4 digits');
        expect(input.getAttribute('aria-invalid')).toBe('true');
        expect(input.getAttribute('aria-required')).toBe('true');
    });
});
