import { UserIcon } from '@hugeicons/core-free-icons';
import { useTranslation } from 'react-i18next';

import {
    Field,
    FieldDescription,
    FieldError,
    FieldLabel,
} from '@/components/ui/field';
import { Icon } from '@/components/ui/icon';
import { Input } from '@/components/ui/input';
import {
    InputGroup,
    InputGroupAddon,
    InputGroupInput,
} from '@/components/ui/input-group';
import { Textarea } from '@/components/ui/textarea';
import {
    PreviewRow,
    PreviewSection,
} from '@/features/kit-preview/components/preview-section';

const states = ['placeholder', 'filled', 'disabled', 'error'] as const;

const sizes = ['default', 'lg'] as const;

/** Input (305:923, Add-on None) and Text Area (306:128) across sizes and states, inside Field. */
export function InputsPreview() {
    const { t } = useTranslation('kit');

    return (
        <>
            <PreviewSection
                id="inputs"
                title={t('sections.inputs')}
                figmaNode="305:923"
            >
                {sizes.map((size) => (
                    <PreviewRow key={size} label={`input · ${size}`}>
                        {states.map((state) => (
                            <Field
                                key={state}
                                className="w-80"
                                required
                                disabled={state === 'disabled'}
                                invalid={state === 'error'}
                            >
                                <FieldLabel>{t('sample.full_name')}</FieldLabel>
                                <InputGroup size={size}>
                                    <InputGroupAddon>
                                        <Icon icon={UserIcon} />
                                    </InputGroupAddon>
                                    <InputGroupInput
                                        placeholder={t(
                                            'sample.full_name_placeholder',
                                        )}
                                        defaultValue={
                                            state === 'filled' ||
                                            state === 'error'
                                                ? t('sample.full_name_value')
                                                : undefined
                                        }
                                    />
                                </InputGroup>
                                {state === 'error' ? (
                                    <FieldError>
                                        {t('sample.required_error')}
                                    </FieldError>
                                ) : (
                                    <FieldDescription>
                                        {t('sample.helper')}
                                    </FieldDescription>
                                )}
                            </Field>
                        ))}
                    </PreviewRow>
                ))}
                <PreviewRow label="input · plain">
                    <Input
                        className="w-80"
                        placeholder={t('sample.full_name_placeholder')}
                        aria-label={t('sample.full_name')}
                    />
                    <Input
                        className="w-80"
                        size="lg"
                        defaultValue={t('sample.full_name_value')}
                        aria-label={t('sample.full_name')}
                    />
                </PreviewRow>
            </PreviewSection>
            <PreviewSection
                id="textarea"
                title={t('sections.textarea')}
                figmaNode="306:128"
            >
                <PreviewRow label="textarea">
                    {states.map((state) => (
                        <Field
                            key={state}
                            className="w-80"
                            disabled={state === 'disabled'}
                            invalid={state === 'error'}
                        >
                            <FieldLabel>{t('sample.notes')}</FieldLabel>
                            <Textarea
                                showCount
                                maxLength={200}
                                placeholder={t('sample.notes_placeholder')}
                                defaultValue={
                                    state === 'filled'
                                        ? t('sample.alert_description')
                                        : undefined
                                }
                            />
                            {state === 'error' ? (
                                <FieldError>
                                    {t('sample.required_error')}
                                </FieldError>
                            ) : (
                                <FieldDescription>
                                    {t('sample.helper')}
                                </FieldDescription>
                            )}
                        </Field>
                    ))}
                </PreviewRow>
            </PreviewSection>
        </>
    );
}
