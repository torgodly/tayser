import { useTranslation } from 'react-i18next';

import { Checkbox } from '@/components/ui/checkbox';
import {
    Field,
    FieldContent,
    FieldDescription,
    FieldLabel,
} from '@/components/ui/field';
import { RadioGroup, RadioGroupItem } from '@/components/ui/radio-group';
import { Switch } from '@/components/ui/switch';
import {
    PreviewRow,
    PreviewSection,
} from '@/features/kit-preview/components/preview-section';

const sizes = ['default', 'lg'] as const;

function CheckboxSection() {
    const { t } = useTranslation('kit');

    return (
        <PreviewSection
            id="checkbox"
            title={t('sections.checkbox')}
            figmaNode="308:61 · 308:136"
        >
            {sizes.map((size) => (
                <PreviewRow key={size} label={`checkbox · ${size}`}>
                    <Checkbox size={size} aria-label={t('states.default')} />
                    <Checkbox
                        size={size}
                        defaultChecked
                        aria-label={t('states.checked')}
                    />
                    <Checkbox
                        size={size}
                        indeterminate
                        aria-label={t('states.indeterminate')}
                    />
                    <Checkbox
                        size={size}
                        disabled
                        aria-label={t('states.disabled')}
                    />
                    <Checkbox
                        size={size}
                        disabled
                        defaultChecked
                        aria-label={t('states.disabled')}
                    />
                    <Checkbox
                        size={size}
                        disabled
                        indeterminate
                        aria-label={t('states.disabled')}
                    />
                </PreviewRow>
            ))}
            <PreviewRow label="checkbox · labelled">
                <Field orientation="horizontal" className="w-80">
                    <Checkbox id="kit-check-a" defaultChecked />
                    <FieldContent>
                        <FieldLabel htmlFor="kit-check-a">
                            {t('sample.option_title')}
                        </FieldLabel>
                        <FieldDescription>
                            {t('sample.option_description')}
                        </FieldDescription>
                    </FieldContent>
                </Field>
                <Field orientation="horizontal" className="w-80" data-disabled>
                    <Checkbox id="kit-check-b" disabled />
                    <FieldContent>
                        <FieldLabel htmlFor="kit-check-b">
                            {t('sample.option_title')}
                        </FieldLabel>
                        <FieldDescription>
                            {t('sample.option_description')}
                        </FieldDescription>
                    </FieldContent>
                </Field>
            </PreviewRow>
        </PreviewSection>
    );
}

function RadioSection() {
    const { t } = useTranslation('kit');

    return (
        <PreviewSection
            id="radio"
            title={t('sections.radio')}
            figmaNode="308:86 · 308:159"
        >
            {sizes.map((size) => (
                <PreviewRow key={size} label={`radio · ${size}`}>
                    <RadioGroup
                        defaultValue="on"
                        className="w-auto flex-row gap-4"
                        aria-label={t('sections.radio')}
                    >
                        <RadioGroupItem
                            size={size}
                            value="off"
                            aria-label={t('states.default')}
                        />
                        <RadioGroupItem
                            size={size}
                            value="on"
                            aria-label={t('states.checked')}
                        />
                    </RadioGroup>
                    <RadioGroup
                        defaultValue="on"
                        disabled
                        className="w-auto flex-row gap-4"
                        aria-label={t('states.disabled')}
                    >
                        <RadioGroupItem
                            size={size}
                            value="off"
                            aria-label={t('states.disabled')}
                        />
                        <RadioGroupItem
                            size={size}
                            value="on"
                            aria-label={t('states.disabled')}
                        />
                    </RadioGroup>
                </PreviewRow>
            ))}
            <PreviewRow label="radio · labelled">
                <RadioGroup
                    defaultValue="a"
                    className="w-80"
                    aria-label={t('sections.radio')}
                >
                    <Field orientation="horizontal">
                        <RadioGroupItem id="kit-radio-a" value="a" />
                        <FieldContent>
                            <FieldLabel htmlFor="kit-radio-a">
                                {t('sample.option_title')}
                            </FieldLabel>
                            <FieldDescription>
                                {t('sample.option_description')}
                            </FieldDescription>
                        </FieldContent>
                    </Field>
                    <Field orientation="horizontal">
                        <RadioGroupItem id="kit-radio-b" value="b" />
                        <FieldContent>
                            <FieldLabel htmlFor="kit-radio-b">
                                {t('sample.option_title')}
                            </FieldLabel>
                            <FieldDescription>
                                {t('sample.option_description')}
                            </FieldDescription>
                        </FieldContent>
                    </Field>
                </RadioGroup>
            </PreviewRow>
        </PreviewSection>
    );
}

function SwitchSection() {
    const { t } = useTranslation('kit');

    return (
        <PreviewSection
            id="switch"
            title={t('sections.switch')}
            figmaNode="308:111 · 308:184"
        >
            {sizes.map((size) => (
                <PreviewRow key={size} label={`switch · ${size}`}>
                    <Switch size={size} aria-label={t('states.default')} />
                    <Switch
                        size={size}
                        defaultChecked
                        aria-label={t('states.checked')}
                    />
                    <Switch
                        size={size}
                        disabled
                        aria-label={t('states.disabled')}
                    />
                    <Switch
                        size={size}
                        disabled
                        defaultChecked
                        aria-label={t('states.disabled')}
                    />
                </PreviewRow>
            ))}
            <PreviewRow label="switch · labelled">
                <Field orientation="horizontal" className="w-80">
                    <FieldContent>
                        <FieldLabel htmlFor="kit-switch">
                            {t('sample.option_title')}
                        </FieldLabel>
                        <FieldDescription>
                            {t('sample.option_description')}
                        </FieldDescription>
                    </FieldContent>
                    <Switch id="kit-switch" defaultChecked />
                </Field>
            </PreviewRow>
        </PreviewSection>
    );
}

/** Checkbox (308:61, 308:136), Radio (308:86, 308:159) and Toggle Switch (308:111, 308:184): sizes, values and disabled. */
export function SelectionPreview() {
    return (
        <>
            <CheckboxSection />
            <RadioSection />
            <SwitchSection />
        </>
    );
}
