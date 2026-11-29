import type { FormDataType } from '@inertiajs/core';
import { useForm } from '@inertiajs/react';

import {
    readFormDraft,
    useSaveFormDraft,
    type DraftData,
} from '@/hooks/use-form-draft';

/**
 * Inertia's `useForm` whose allow-listed fields survive an idle sign-out (ADR 0003 §5): it starts from the saved
 * draft, keeps the draft in sync while the user types, and returns `clearDraft` for a successful submit. Every
 * portal form that takes more than a click uses it; secrets and restricted personal data are never stored.
 */
export function useDraftForm<T extends DraftData & FormDataType<T>>(
    key: string,
    defaults: T,
    allowedFields: readonly string[],
) {
    const form = useForm<T>(() => readFormDraft(key, defaults, allowedFields));
    const clearDraft = useSaveFormDraft(key, form.data, allowedFields);

    return { form, clearDraft };
}
