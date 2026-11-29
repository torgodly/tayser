// @vitest-environment jsdom
import { cleanup, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { useState } from 'react';
import { afterEach, describe, expect, it } from 'vite-plus/test';

import {
    Field,
    FieldDescription,
    FieldError,
    FieldLabel,
} from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { InputGroup, InputGroupInput } from '@/components/ui/input-group';
import { Textarea } from '@/components/ui/textarea';
import { describedText } from '@/test/described-text';
import { renderWithProviders } from '@/test/render-with-providers';

afterEach(cleanup);

describe('Field', () => {
    it('labels the control and describes it with the helper text', () => {
        renderWithProviders(
            <Field>
                <FieldLabel>Full name</FieldLabel>
                <Input />
                <FieldDescription>As on your ID</FieldDescription>
            </Field>,
        );
        const input = screen.getByRole('textbox', { name: 'Full name' });

        expect(describedText(input)).toBe('As on your ID');
        expect(input.hasAttribute('aria-invalid')).toBe(false);
    });

    it('links the error and marks the control invalid', () => {
        renderWithProviders(
            <Field invalid>
                <FieldLabel>Full name</FieldLabel>
                <Input />
                <FieldError>Enter your full name</FieldError>
            </Field>,
        );
        const input = screen.getByRole('textbox', { name: 'Full name' });

        expect(input.getAttribute('aria-invalid')).toBe('true');
        expect(describedText(input)).toBe('Enter your full name');
    });

    it('announces required in the label and on the control', () => {
        renderWithProviders(
            <Field required>
                <FieldLabel>Full name</FieldLabel>
                <InputGroup>
                    <InputGroupInput />
                </InputGroup>
            </Field>,
        );
        const input = screen.getByRole('textbox', {
            name: 'Full name required',
        });

        expect(input.getAttribute('aria-required')).toBe('true');
    });

    it('wires a text area with its counter', () => {
        renderWithProviders(
            <Field>
                <FieldLabel>Notes</FieldLabel>
                <Textarea showCount maxLength={200} defaultValue="Hello" />
                <FieldDescription>Optional</FieldDescription>
            </Field>,
        );
        const textarea = screen.getByRole('textbox', { name: 'Notes' });

        expect(describedText(textarea)).toBe('Optional');
        expect(screen.getByText('5 of 200 characters')).not.toBeNull();
    });

    it('announces an error only when it appears after the first render', async () => {
        renderWithProviders(<SubmittableName />);

        expect(screen.queryByRole('alert')).toBeNull();
        await userEvent.click(screen.getByRole('button', { name: 'Submit' }));

        expect(screen.getByRole('alert').textContent).toBe(
            'Enter your full name',
        );
    });
});

/** A field whose error arrives after a submit, as server validation errors do. */
function SubmittableName() {
    const [error, setError] = useState<string | undefined>(undefined);

    return (
        <Field invalid={error !== undefined}>
            <FieldLabel>Full name</FieldLabel>
            <Input />
            <FieldError>{error}</FieldError>
            <button
                type="button"
                onClick={() => setError('Enter your full name')}
            >
                Submit
            </button>
        </Field>
    );
}
