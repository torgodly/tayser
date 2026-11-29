import { Store01Icon } from '@hugeicons/core-free-icons';
import { router } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

import { Icon } from '@/components/ui/icon';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import merchant from '@/routes/merchant';

import type { HomeBranch } from './types';

const ALL = 'all';

/**
 * «اختر الفرع» (MW-1.0 «اختيار الفرع» 4132:43466): the owner shows one branch or all of them; the choice stays in the URL
 * and reloads the home's figures.
 */
export function HomeBranchPicker({
    branches,
    selected,
}: {
    branches: HomeBranch[];
    selected: string | null;
}) {
    const { t } = useTranslation('home');
    const items = [
        { value: ALL, label: t('all_branches') },
        ...branches.map((branch) => ({
            value: branch.public_id,
            label: branch.name,
        })),
    ];

    return (
        <Select
            items={items}
            value={selected ?? ALL}
            onValueChange={(value) =>
                router.get(
                    merchant.dashboard.url(),
                    value === ALL || value === null ? {} : { branch: value },
                    { preserveScroll: true, replace: true },
                )
            }
        >
            <SelectTrigger aria-label={t('choose_branch')} className="w-44">
                <Icon icon={Store01Icon} />
                <SelectValue />
            </SelectTrigger>
            <SelectContent>
                {items.map((item) => (
                    <SelectItem key={item.value} value={item.value}>
                        {item.label}
                    </SelectItem>
                ))}
            </SelectContent>
        </Select>
    );
}
