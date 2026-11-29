import {
    Copy01Icon,
    Delete02Icon,
    Download04Icon,
    Location01Icon,
    MoreVerticalIcon,
    PencilEdit02Icon,
} from '@hugeicons/core-free-icons';
import { useTranslation } from 'react-i18next';

import { AlertAction } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuCheckboxItem,
    DropdownMenuContent,
    DropdownMenuFooter,
    DropdownMenuItem,
    DropdownMenuRadioGroup,
    DropdownMenuRadioItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
    Field,
    FieldDescription,
    FieldError,
    FieldLabel,
} from '@/components/ui/field';
import { Icon } from '@/components/ui/icon';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    PreviewRow,
    PreviewSection,
} from '@/features/kit-preview/components/preview-section';

const cities = ['tripoli', 'benghazi', 'misrata', 'zawiya', 'sabha'] as const;
const states = ['placeholder', 'filled', 'disabled', 'error'] as const;
const sizes = ['default', 'lg'] as const;

function SelectSection() {
    const { t } = useTranslation('kit');
    const items = cities.map((city) => ({
        value: city,
        label: t(`sample.cities.${city}`),
    }));

    return (
        <PreviewSection
            id="select"
            title={t('sections.select')}
            figmaNode="314:417"
        >
            {sizes.map((size) => (
                <PreviewRow key={size} label={`select · ${size}`}>
                    {states.map((state) => (
                        <Field
                            key={state}
                            className="w-70"
                            disabled={state === 'disabled'}
                            invalid={state === 'error'}
                        >
                            <FieldLabel>{t('sample.city')}</FieldLabel>
                            <Select
                                items={items}
                                defaultValue={
                                    state === 'placeholder' ||
                                    state === 'disabled'
                                        ? null
                                        : 'tripoli'
                                }
                            >
                                <SelectTrigger size={size}>
                                    <Icon icon={Location01Icon} />
                                    <SelectValue
                                        placeholder={t(
                                            'sample.city_placeholder',
                                        )}
                                    />
                                </SelectTrigger>
                                <SelectContent>
                                    {items.map((item) => (
                                        <SelectItem
                                            key={item.value}
                                            value={item.value}
                                        >
                                            {item.label}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                            {state === 'error' ? (
                                <FieldError icon={false}>
                                    {t('sample.city_placeholder')}
                                </FieldError>
                            ) : (
                                <FieldDescription>
                                    {t('sample.city_helper')}
                                </FieldDescription>
                            )}
                        </Field>
                    ))}
                </PreviewRow>
            ))}
        </PreviewSection>
    );
}

function MenuSection() {
    const { t } = useTranslation('kit');
    const items = cities.map((city) => ({
        value: city,
        label: t(`sample.cities.${city}`),
    }));

    return (
        <PreviewSection
            id="menu"
            title={t('sections.menu')}
            figmaNode="314:326 · 314:210"
        >
            <PreviewRow label="simple · single · multi-select">
                <DropdownMenu>
                    <DropdownMenuTrigger
                        render={
                            <Button
                                variant="outline"
                                size="icon"
                                aria-label={t('sample.menu.open')}
                            />
                        }
                    >
                        <Icon icon={MoreVerticalIcon} />
                    </DropdownMenuTrigger>
                    <DropdownMenuContent className="w-70">
                        <DropdownMenuItem>
                            <Icon icon={PencilEdit02Icon} />
                            {t('sample.menu.edit')}
                        </DropdownMenuItem>
                        <DropdownMenuItem>
                            <Icon icon={Copy01Icon} />
                            {t('sample.menu.copy')}
                        </DropdownMenuItem>
                        <DropdownMenuItem>
                            <Icon icon={Download04Icon} />
                            {t('sample.menu.download')}
                        </DropdownMenuItem>
                        <DropdownMenuSeparator />
                        <DropdownMenuItem variant="destructive">
                            <Icon icon={Delete02Icon} />
                            {t('sample.menu.cancel')}
                        </DropdownMenuItem>
                    </DropdownMenuContent>
                </DropdownMenu>
                <DropdownMenu>
                    <DropdownMenuTrigger render={<Button variant="outline" />}>
                        {t('sample.city')}
                    </DropdownMenuTrigger>
                    <DropdownMenuContent className="w-70">
                        <DropdownMenuRadioGroup defaultValue="tripoli">
                            {items.map((item) => (
                                <DropdownMenuRadioItem
                                    key={item.value}
                                    value={item.value}
                                >
                                    {item.label}
                                </DropdownMenuRadioItem>
                            ))}
                        </DropdownMenuRadioGroup>
                    </DropdownMenuContent>
                </DropdownMenu>
                <DropdownMenu>
                    <DropdownMenuTrigger render={<Button variant="outline" />}>
                        {t('sample.menu.filter')}
                    </DropdownMenuTrigger>
                    <DropdownMenuContent className="w-70">
                        <DropdownMenuCheckboxItem defaultChecked>
                            {t('sample.menu.paid')}
                        </DropdownMenuCheckboxItem>
                        <DropdownMenuCheckboxItem defaultChecked>
                            {t('sample.menu.review')}
                        </DropdownMenuCheckboxItem>
                        <DropdownMenuCheckboxItem>
                            {t('sample.menu.late')}
                        </DropdownMenuCheckboxItem>
                        <DropdownMenuCheckboxItem disabled>
                            {t('sample.menu.void')}
                        </DropdownMenuCheckboxItem>
                        <DropdownMenuSeparator />
                        <DropdownMenuFooter>
                            <AlertAction>{t('sample.menu.apply')}</AlertAction>
                            <AlertAction variant="secondary">
                                {t('sample.menu.clear')}
                            </AlertAction>
                        </DropdownMenuFooter>
                    </DropdownMenuContent>
                </DropdownMenu>
            </PreviewRow>
        </PreviewSection>
    );
}

/** Select (314:417) in its states, and Menu (314:326): simple with icons, single choice, and multi-select. */
export function SelectMenuPreview() {
    return (
        <>
            <SelectSection />
            <MenuSection />
        </>
    );
}
