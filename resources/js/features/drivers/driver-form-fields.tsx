import { Location01Icon } from '@hugeicons/core-free-icons';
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
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';

import type { DriverRow, DriversPageProps } from './types';

/**
 * The driver form's fields (MW-4.4 4160:67650): «الاسم الكامل» and «رقم الهاتف» (required, the phone left to right as
 * «09X XXX XXXX»), «الفرع» (Select with the location glyph) and «المركبة» with its hint. Submitted by name.
 */
export function DriverFormFields({
    driver,
    branches,
    branch,
    errors,
}: {
    driver: DriverRow | null;
    branches: DriversPageProps['branches'];
    branch: string | null;
    errors: Partial<Record<string, string>>;
}) {
    const { t } = useTranslation('drivers');

    return (
        <>
            <Field required invalid={errors.name !== undefined}>
                <FieldLabel htmlFor="driver-name">{t('form.name')}</FieldLabel>
                <Input
                    id="driver-name"
                    name="name"
                    maxLength={120}
                    defaultValue={driver?.name}
                    placeholder={t('form.name_placeholder')}
                />
                <FieldError>{errors.name}</FieldError>
            </Field>
            <Field required invalid={errors.phone !== undefined}>
                <FieldLabel htmlFor="driver-phone">
                    {t('form.phone')}
                </FieldLabel>
                <Input
                    id="driver-phone"
                    name="phone"
                    type="tel"
                    dir="ltr"
                    inputMode="tel"
                    defaultValue={driver?.phone_display}
                    placeholder={t('form.phone_placeholder')}
                />
                <FieldError>{errors.phone}</FieldError>
            </Field>
            <Field invalid={errors.branch !== undefined}>
                <FieldLabel>{t('form.branch')}</FieldLabel>
                <Select
                    name="branch"
                    defaultValue={branch}
                    items={branches.map((each) => ({
                        value: each.public_id,
                        label: each.name,
                    }))}
                >
                    <SelectTrigger
                        aria-label={t('form.branch')}
                        className="w-full"
                    >
                        <Icon icon={Location01Icon} />
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        {branches.map((each) => (
                            <SelectItem
                                key={each.public_id}
                                value={each.public_id}
                            >
                                {each.name}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>
                <FieldError>{errors.branch}</FieldError>
            </Field>
            <Field invalid={errors.vehicle !== undefined}>
                <FieldLabel htmlFor="driver-vehicle">
                    {t('form.vehicle')}
                </FieldLabel>
                <Input
                    id="driver-vehicle"
                    name="vehicle"
                    maxLength={80}
                    defaultValue={driver?.vehicle ?? ''}
                    placeholder={t('form.vehicle_placeholder')}
                />
                <FieldDescription>{t('form.vehicle_hint')}</FieldDescription>
                <FieldError>{errors.vehicle}</FieldError>
            </Field>
        </>
    );
}
