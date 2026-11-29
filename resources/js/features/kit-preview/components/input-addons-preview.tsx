import {
    ArrowDown01Icon,
    CallIcon,
    LockKeyIcon,
    Money03Icon,
    Search01Icon,
    ViewIcon,
    ViewOffIcon,
} from '@hugeicons/core-free-icons';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';

import { Field, FieldError, FieldLabel } from '@/components/ui/field';
import { Icon } from '@/components/ui/icon';
import {
    InputGroup,
    InputGroupAddon,
    InputGroupButton,
    InputGroupInput,
    InputGroupSeparator,
    InputGroupText,
} from '@/components/ui/input-group';
import { Kbd } from '@/components/ui/kbd';
import {
    PreviewRow,
    PreviewSection,
} from '@/features/kit-preview/components/preview-section';

/** Input add-ons (Search, Currency, Phone, Password) composed from InputGroup. */
export function InputAddonsPreview() {
    const { t } = useTranslation('kit');
    const [showPassword, setShowPassword] = useState(false);

    return (
        <PreviewSection
            id="input-addons"
            title={t('sections.input_addons')}
            figmaNode="305:179 · 305:353 · 305:539 · 305:749"
        >
            <PreviewRow label="search · currency">
                <InputGroup className="w-80">
                    <InputGroupAddon>
                        <Icon icon={Search01Icon} />
                    </InputGroupAddon>
                    <InputGroupInput
                        aria-label={t('sample.search_placeholder')}
                        placeholder={t('sample.search_placeholder')}
                    />
                    <InputGroupAddon align="inline-end">
                        <Kbd>{'⌘K'}</Kbd>
                    </InputGroupAddon>
                </InputGroup>
                <Field className="w-80" required invalid>
                    <FieldLabel>{t('sample.amount')}</FieldLabel>
                    <InputGroup>
                        <InputGroupAddon>
                            <Icon icon={Money03Icon} />
                        </InputGroupAddon>
                        <InputGroupInput
                            dir="ltr"
                            inputMode="decimal"
                            defaultValue="4,500.00"
                        />
                        <InputGroupAddon align="inline-end">
                            <InputGroupSeparator />
                            <InputGroupText>
                                {t('sample.currency')}
                            </InputGroupText>
                        </InputGroupAddon>
                    </InputGroup>
                    <FieldError>{t('sample.amount_error')}</FieldError>
                </Field>
            </PreviewRow>
            <PreviewRow label="phone · password">
                <InputGroup className="w-80">
                    <InputGroupAddon>
                        <Icon icon={CallIcon} />
                    </InputGroupAddon>
                    <InputGroupInput
                        dir="ltr"
                        type="tel"
                        autoComplete="tel"
                        aria-label={t('sample.phone')}
                        placeholder={t('sample.phone_placeholder')}
                    />
                    <InputGroupAddon align="inline-end">
                        <InputGroupSeparator />
                        <InputGroupText
                            dir="ltr"
                            className="gap-2 font-medium text-foreground"
                        >
                            {t('sample.country_code')}
                            <Icon
                                icon={ArrowDown01Icon}
                                size="xs"
                                className="text-icon-secondary"
                            />
                        </InputGroupText>
                    </InputGroupAddon>
                </InputGroup>
                <InputGroup className="w-80">
                    <InputGroupAddon>
                        <Icon icon={LockKeyIcon} />
                    </InputGroupAddon>
                    <InputGroupInput
                        type={showPassword ? 'text' : 'password'}
                        autoComplete="current-password"
                        aria-label={t('sample.password')}
                        placeholder={t('sample.password_placeholder')}
                    />
                    <InputGroupAddon align="inline-end">
                        <InputGroupButton
                            aria-label={t('sample.show_password')}
                            aria-pressed={showPassword}
                            onClick={() => setShowPassword(!showPassword)}
                        >
                            <Icon
                                icon={showPassword ? ViewIcon : ViewOffIcon}
                                size="sm"
                            />
                        </InputGroupButton>
                    </InputGroupAddon>
                </InputGroup>
            </PreviewRow>
        </PreviewSection>
    );
}
