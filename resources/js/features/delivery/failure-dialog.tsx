import { useForm } from '@inertiajs/react';
import { useId } from 'react';
import { useTranslation } from 'react-i18next';

import { ChoiceList } from '@/components/choice-list';
import { FormMessage } from '@/components/form-message';
import {
    ResultDialog,
    ResultDialogActions,
    resultDialogActions,
} from '@/components/result-dialog';
import { Button } from '@/components/ui/button';
import { Field, FieldError, FieldLabel } from '@/components/ui/field';
import { Textarea } from '@/components/ui/textarea';
import merchant from '@/routes/merchant';

import type { FailureReason } from './types';

const REASONS: FailureReason[] = [
    'customer_unreachable',
    'wrong_address',
    'customer_postponed',
    'customer_refused',
    'other',
];

/**
 * «لماذا تعذّر التوصيل؟» (MW-4.2 4159:62671): Figma's reasons in its order; one press records it (texted to the
 * customer) and the second attempt's window follows. «سبب آخر» asks for the reason in a note first.
 */
export function FailureDialog({
    delivery,
    onClose,
}: {
    delivery: string;
    onClose: () => void;
}) {
    const { t } = useTranslation('delivery');
    const noteId = useId();
    const form = useForm<{
        reason: FailureReason | '';
        note: string;
        order?: string;
    }>({ reason: '', note: '' });
    const submit = (reason: FailureReason, note: string) => {
        form.transform(() => ({ reason, note }));
        form.post(merchant.delivery.failure.store.url(delivery), {
            preserveScroll: true,
        });
    };

    return (
        <ResultDialog
            title={t('failure.title')}
            open
            focusStep
            onOpenChange={(open) => !open && onClose()}
        >
            <ChoiceList
                className={
                    form.data.reason === 'other'
                        ? undefined
                        : resultDialogActions({ spacing: 'end' })
                }
                label={t('failure.title')}
                chosen={form.data.reason === '' ? null : form.data.reason}
                onChoose={(reason) => {
                    form.setData('reason', reason);

                    if (reason !== 'other') {
                        submit(reason, '');
                    }
                }}
                choices={REASONS.map((reason) => ({
                    value: reason,
                    label: t(`reasons.${reason}`),
                    disabled: form.processing,
                }))}
            />
            {form.errors.order !== undefined && (
                <FormMessage>{form.errors.order}</FormMessage>
            )}
            {form.data.reason === 'other' && (
                <form
                    className="flex flex-col gap-4"
                    onSubmit={(event) => {
                        event.preventDefault();
                        submit('other', form.data.note);
                    }}
                >
                    <Field invalid={form.errors.note !== undefined}>
                        <FieldLabel htmlFor={noteId}>
                            {t('failure.note')}
                        </FieldLabel>
                        <Textarea
                            id={noteId}
                            autoFocus
                            maxLength={500}
                            value={form.data.note}
                            placeholder={t('failure.note_placeholder')}
                            onChange={(event) =>
                                form.setData('note', event.target.value)
                            }
                        />
                        <FieldError>{form.errors.note}</FieldError>
                    </Field>
                    <ResultDialogActions>
                        <Button
                            type="submit"
                            size="xl"
                            loading={form.processing}
                        >
                            {t('failure.submit')}
                        </Button>
                    </ResultDialogActions>
                </form>
            )}
        </ResultDialog>
    );
}
