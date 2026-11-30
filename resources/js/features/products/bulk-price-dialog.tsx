import { useForm } from '@inertiajs/react';
import { useId } from 'react';
import { useTranslation } from 'react-i18next';

import { ResultDialog } from '@/components/result-dialog';
import { Button } from '@/components/ui/button';
import {
    Field,
    FieldDescription,
    FieldError,
    FieldLabel,
} from '@/components/ui/field';
import {
    InputGroup,
    InputGroupAddon,
    InputGroupInput,
    InputGroupText,
} from '@/components/ui/input-group';
import { formatList, formatNumber } from '@/lib/format';
import merchant from '@/routes/merchant';

import { LargePriceAlert } from './large-price-alert';
import { usePriceNotice } from './price-notice';

/**
 * «تعديل السعر» for the selected products (MW-2.0 bulk action): one percentage (− lowers) applied to both of each
 * product's prices, rounded to the dinar, for new orders only. A move above 30% asks for confirmation first.
 */
export function BulkPriceDialog({
    publicIds,
    names,
    onClose,
}: {
    publicIds: string[];
    names: string[];
    onClose: () => void;
}) {
    const { t, i18n } = useTranslation('products');
    const id = useId();
    const announce = usePriceNotice();
    const form = useForm({
        products: publicIds,
        percent: '',
        confirm_large_price_change: false,
    });
    const submit = (confirm: boolean) => {
        form.transform((data) => ({
            ...data,
            confirm_large_price_change: confirm,
        }));
        form.post(merchant.products.prices.store.url(), {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => {
                announce(
                    publicIds.length === 1
                        ? { kind: 'updated', name: names[0] ?? '' }
                        : { kind: 'updated_many', count: publicIds.length },
                );
                onClose();
            },
        });
    };
    const warning = (form.errors as Record<string, string | undefined>)
        .large_price_change;

    return (
        <ResultDialog
            title={t('bulk.price_title', {
                count: publicIds.length,
                formatted: formatNumber(publicIds.length, i18n.language),
                name: names[0] ?? '',
            })}
            open
            onOpenChange={(open) => !open && onClose()}
            actions={
                <Button
                    size="xl"
                    loading={form.processing}
                    onClick={() => submit(false)}
                >
                    {t('bulk.price_apply')}
                </Button>
            }
        >
            {warning !== undefined && (
                <LargePriceAlert
                    name={formatList(names, i18n.language)}
                    message={warning}
                    processing={form.processing}
                    onConfirm={() => submit(true)}
                    onEdit={() => document.getElementById(id)?.focus()}
                />
            )}
            <Field invalid={form.errors.percent !== undefined}>
                <FieldLabel htmlFor={id}>{t('bulk.percent')}</FieldLabel>
                <InputGroup>
                    <InputGroupInput
                        id={id}
                        type="number"
                        inputMode="numeric"
                        dir="ltr"
                        value={form.data.percent}
                        onChange={(event) =>
                            form.setData('percent', event.currentTarget.value)
                        }
                    />
                    <InputGroupAddon align="inline-end">
                        <InputGroupText>
                            {t('bulk.percent_sign')}
                        </InputGroupText>
                    </InputGroupAddon>
                </InputGroup>
                <FieldDescription>{t('bulk.percent_hint')}</FieldDescription>
                {form.errors.percent !== undefined && (
                    <FieldError>{form.errors.percent}</FieldError>
                )}
            </Field>
        </ResultDialog>
    );
}
