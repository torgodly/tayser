import { useEffect, useRef, useState } from 'react';

import { editableAmount, groupedAmount, plainAmount } from './amount-input';

/**
 * The behaviour every dinar amount field shares (MoneyInput, «سعر الباقة»): grouped while at rest («4,000.00»); on
 * focus the plain number («4000») with all of it selected, so typing replaces the price instead of appending to it;
 * while typing only digits and the point are kept. The form always receives the plain string the server parses.
 */
export function useAmountField({
    value,
    onChange,
    locale,
    compact = false,
}: {
    value: string;
    onChange: (value: string) => void;
    locale: string;
    compact?: boolean;
}) {
    const ref = useRef<HTMLInputElement>(null);
    const pointerFocus = useRef(false);
    const [draft, setDraft] = useState<string | null>(null);
    const editing = draft !== null;

    useEffect(() => {
        if (editing) {
            ref.current?.select();
        }
    }, [editing]);

    return {
        ref,
        value: draft ?? groupedAmount(value, locale, compact),
        onPointerDown: () => {
            pointerFocus.current = document.activeElement !== ref.current;
        },
        onMouseUp: (event: { preventDefault: () => void }) => {
            // A click that focused the field would otherwise collapse the selection made on focus.
            if (pointerFocus.current) {
                pointerFocus.current = false;
                event.preventDefault();
            }
        },
        onFocus: () => setDraft(editableAmount(value)),
        onBlur: () => setDraft(null),
        onChange: (event: { currentTarget: { value: string } }) => {
            const typed = plainAmount(event.currentTarget.value);
            setDraft(typed);
            onChange(typed);
        },
    };
}
