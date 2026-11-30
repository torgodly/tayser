// @vitest-environment jsdom
import { cleanup, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { useState } from 'react';
import { afterEach, describe, expect, it, vi } from 'vite-plus/test';

import { renderWithProviders } from '@/test/render-with-providers';

import products from '../../../../lang/frontend/en/products.json';
import { editableAmount } from './amount-input';
import { BundlePrice } from './bundles/bundle-price';
import { MoneyField } from './money-field';
import { MoneyInput } from './money-input';
import { QuickEditLine } from './quick-edit/quick-edit-line';

afterEach(cleanup);

type Field = 'edit' | 'quick' | 'extra' | 'bundle' | 'line';

/** Each grouped amount field of MW-2, holding the form's plain string as the page does. */
function Harness({
    field,
    initial,
    onChange,
}: {
    field: Field;
    initial: string;
    onChange: (value: string) => void;
}) {
    const [value, setValue] = useState(initial);
    const change = (next: string) => {
        setValue(next);
        onChange(next);
    };

    switch (field) {
        case 'edit':
            return (
                <MoneyInput
                    icon
                    label="price"
                    value={value}
                    onChange={change}
                />
            );
        case 'quick':
            return (
                <MoneyInput
                    compact
                    label="price"
                    value={value}
                    onChange={change}
                />
            );
        case 'extra':
            return (
                <MoneyField
                    id="price-cash"
                    label="price"
                    value={value}
                    onChange={change}
                />
            );
        case 'bundle':
            return <BundlePrice value={value} quote={null} onChange={change} />;
        case 'line':
            return (
                <ul>
                    <QuickEditLine
                        id="quick-price-1"
                        label="price"
                        price={value}
                        quantity={4}
                        reserved={0}
                        canStock
                        onPrice={change}
                        onQuantity={() => undefined}
                    />
                </ul>
            );
    }
}

function renderField(field: Field, initial = '4000.00') {
    const onChange = vi.fn();
    renderWithProviders(
        <>
            <button type="button">before</button>
            <Harness field={field} initial={initial} onChange={onChange} />
        </>,
        { products },
    );
    const input =
        field === 'line'
            ? screen.getByRole('textbox', { name: /price/i })
            : screen.getAllByRole('textbox')[0];

    if (!(input instanceof HTMLInputElement)) {
        throw new Error('No amount input');
    }

    return { input, onChange };
}

const fields: { field: Field; rest: string }[] = [
    { field: 'edit', rest: '4,000.00' },
    { field: 'quick', rest: '4,000' },
    { field: 'extra', rest: '4,000.00' },
    { field: 'bundle', rest: '4,000.00' },
    { field: 'line', rest: '4,000' },
];

describe('grouped amount fields (QA R2)', () => {
    it.each(fields)(
        '$field: tabbing in selects the plain amount, so typing replaces it',
        async ({ field, rest }) => {
            const user = userEvent.setup();
            const { input, onChange } = renderField(field);

            expect(input.value).toBe(rest);

            await user.click(screen.getByRole('button', { name: 'before' }));
            await user.tab();

            expect(document.activeElement).toBe(input);
            expect(input.value).toBe('4000');
            expect(input.selectionStart).toBe(0);
            expect(input.selectionEnd).toBe(4);

            await user.keyboard('5000');

            expect(input.value).toBe('5000');
            expect(onChange).toHaveBeenLastCalledWith('5000');
        },
    );

    it.each(fields)(
        '$field: clicking in selects it too, and leaving groups the new amount',
        async ({ field }) => {
            const user = userEvent.setup();
            const { input, onChange } = renderField(field, '3750.50');

            await user.click(input);

            expect(input.value).toBe('3750.5');
            expect(input.selectionStart).toBe(0);
            expect(input.selectionEnd).toBe(6);

            await user.keyboard('4200.75');
            await user.click(screen.getByRole('button', { name: 'before' }));

            expect(onChange).toHaveBeenLastCalledWith('4200.75');
            expect(input.value).toBe('4,200.75');
        },
    );

    it('keeps a decimal point while it is being typed', async () => {
        const user = userEvent.setup();
        const { input, onChange } = renderField('edit', '');

        await user.click(input);
        await user.keyboard('12.');

        expect(input.value).toBe('12.');

        await user.keyboard('5');

        expect(onChange).toHaveBeenLastCalledWith('12.5');
    });
});

describe('editableAmount', () => {
    it('drops grouping and trailing zero decimals only', () => {
        expect(editableAmount('4,000.00')).toBe('4000');
        expect(editableAmount('3750.50')).toBe('3750.5');
        expect(editableAmount('3750.125')).toBe('3750.125');
        expect(editableAmount('100')).toBe('100');
        expect(editableAmount('')).toBe('');
    });
});
