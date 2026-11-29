import { useTranslation } from 'react-i18next';

import type { SelectOption } from '@/components/stacked-select-field';

/** The business types and cities offered on the application, as their labels (stored as entered, ADR 0006 §4). */
const LISTS = {
    categories: [
        'electronics',
        'appliances',
        'furniture',
        'fashion',
        'watches',
        'general',
        'other',
    ],
    cities: [
        'tripoli',
        'benghazi',
        'misrata',
        'zawiya',
        'zliten',
        'khoms',
        'sabha',
        'bayda',
        'tobruk',
        'gharyan',
    ],
} as const;

/**
 * A choice list's options; a value saved earlier that is not in the list (typed on the register, read from a photo)
 * stays selectable.
 */
export function useChoiceOptions(
    list: keyof typeof LISTS,
    current: string | null | undefined,
): SelectOption[] {
    const { t } = useTranslation('onboarding');
    const options = LISTS[list].map((key) => {
        const label = t(`${list}.${key}`);

        return { value: label, label };
    });

    if (
        current === null ||
        current === undefined ||
        current === '' ||
        options.some((option) => option.value === current)
    ) {
        return options;
    }

    return [{ value: current, label: current }, ...options];
}
