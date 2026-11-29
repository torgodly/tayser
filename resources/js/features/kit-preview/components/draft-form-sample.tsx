import { useId } from 'react';
import { useTranslation } from 'react-i18next';

import { Field, FieldDescription, FieldLabel } from '@/components/ui/field';
import { Textarea } from '@/components/ui/textarea';
import { useDraftForm } from '@/hooks/use-draft-form';

const DRAFT_FIELDS = ['note'] as const;

/** A form on `useDraftForm`: type, reload the page (as after an idle sign-out) and the note comes back. */
export function DraftFormSample() {
    const { t } = useTranslation('kit');
    const id = useId();
    const { form } = useDraftForm(
        'kit.draft-sample',
        { note: '' },
        DRAFT_FIELDS,
    );

    return (
        <Field>
            <FieldLabel htmlFor={id}>{t('sample.draft_label')}</FieldLabel>
            <Textarea
                id={id}
                value={form.data.note}
                onChange={(event) =>
                    form.setData('note', event.currentTarget.value)
                }
            />
            <FieldDescription>{t('sample.draft_hint')}</FieldDescription>
        </Field>
    );
}
