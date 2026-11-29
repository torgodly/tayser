import { Building03Icon } from '@hugeicons/core-free-icons';
import { useTranslation } from 'react-i18next';

import { Field, FieldLabel } from '@/components/ui/field';
import { Icon } from '@/components/ui/icon';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';

import type { NamedRef } from '../types';

/** The branch whose quantities an import sets (one branch per file); only the owner, who sees several, picks it. */
export function ImportBranchPicker({
    branches,
    value,
    onChange,
}: {
    branches: NamedRef[];
    value: string;
    onChange: (branch: string) => void;
}) {
    const { t } = useTranslation('products');

    return (
        <Field>
            <FieldLabel>{t('import.branch')}</FieldLabel>
            <Select
                items={branches.map((branch) => ({
                    value: branch.public_id,
                    label: branch.name,
                }))}
                value={value}
                onValueChange={(next) => next !== null && onChange(next)}
            >
                <SelectTrigger
                    aria-label={t('import.branch')}
                    className="w-full"
                >
                    <Icon icon={Building03Icon} />
                    <SelectValue />
                </SelectTrigger>
                <SelectContent>
                    {branches.map((branch) => (
                        <SelectItem
                            key={branch.public_id}
                            value={branch.public_id}
                        >
                            {branch.name}
                        </SelectItem>
                    ))}
                </SelectContent>
            </Select>
        </Field>
    );
}
