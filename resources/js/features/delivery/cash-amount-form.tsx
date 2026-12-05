import { useId } from 'react';
import { useTranslation } from 'react-i18next';

import { ResultDialogActions } from '@/components/result-dialog';
import { Button } from '@/components/ui/button';
import {
    Field,
    FieldDescription,
    FieldError,
    FieldLabel,
} from '@/components/ui/field';
import { Input } from '@/components/ui/input';

/**
 * «المبلغ مختلف» (MW-4.3, not drawn in Figma): the kit's money field for what the driver handed over, «تسجيل المبلغ»
 * and «تراجع». The difference is recorded against the driver.
 */
export function CashAmountForm({
    value,
    placeholder,
    due,
    error,
    processing,
    onChange,
    onSubmit,
    onBack,
}: {
    value: string;
    placeholder: string;
    due: string;
    error: string | undefined;
    processing: boolean;
    onChange: (value: string) => void;
    onSubmit: () => void;
    onBack: () => void;
}) {
    const { t } = useTranslation('delivery');
    const id = useId();

    return (
        <form
            className="flex flex-col gap-4"
            onSubmit={(event) => {
                event.preventDefault();
                onSubmit();
            }}
        >
            <Field invalid={error !== undefined}>
                <FieldLabel htmlFor={id}>{t('cash.received')}</FieldLabel>
                <Input
                    id={id}
                    autoFocus
                    inputMode="decimal"
                    aria-invalid={error !== undefined || undefined}
                    dir="ltr"
                    value={value}
                    placeholder={placeholder}
                    onChange={(event) => onChange(event.target.value)}
                />
                <FieldDescription>
                    {t('cash.received_hint', { amount: due })}
                </FieldDescription>
                <FieldError>{error}</FieldError>
            </Field>
            <ResultDialogActions spacing="form">
                <Button type="submit" size="xl" loading={processing}>
                    {t('cash.record')}
                </Button>
                <Button
                    type="button"
                    size="xl"
                    variant="ghost"
                    onClick={onBack}
                >
                    {t('cash.back')}
                </Button>
            </ResultDialogActions>
        </form>
    );
}
