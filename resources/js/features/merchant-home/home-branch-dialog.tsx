import { Tick02Icon } from '@hugeicons/core-free-icons';
import { router } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

import { ResultDialog } from '@/components/result-dialog';
import { Icon } from '@/components/ui/icon';
import { cn } from '@/lib/utils';
import merchant from '@/routes/merchant';

import type { HomeBranch } from './types';

/**
 * «اختر الفرع» (MW-1.0 «اختيار الفرع» 4132:43466), opened from the sidebar's context card: the owner shows one branch,
 * or every branch with the figures added up. The current choice is marked with a check; picking one reloads the home
 * with `?branch=` and closes the window.
 */
export function HomeBranchDialog({
    open,
    onOpenChange,
    branches,
    selected,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    branches: HomeBranch[];
    selected: string | null;
}) {
    const { t } = useTranslation('home');
    const options = [
        ...branches.map((branch) => ({
            value: branch.public_id,
            label: branch.name,
        })),
        { value: null, label: t('all_branches_combined') },
    ];
    const choose = (value: string | null) => {
        onOpenChange(false);
        router.get(
            merchant.dashboard.url(),
            value === null ? {} : { branch: value },
            { preserveScroll: true, replace: true },
        );
    };

    return (
        <ResultDialog
            title={t('choose_branch')}
            open={open}
            onOpenChange={onOpenChange}
        >
            <ul aria-label={t('choose_branch')} className="flex flex-col pb-24">
                {options.map((option) => {
                    const current = option.value === selected;

                    return (
                        <li key={option.value ?? 'all'}>
                            <button
                                type="button"
                                aria-current={current || undefined}
                                onClick={() => choose(option.value)}
                                className={cn(
                                    'flex h-9.5 w-full items-center gap-2 rounded-md px-2.5 text-start text-sm font-medium text-foreground outline-none hover:bg-nav-hover focus-visible:shadow-focus',
                                    current &&
                                        'bg-brand-subtle font-bold text-brand-subtle-foreground hover:bg-brand-subtle',
                                )}
                            >
                                <span className="flex-1 truncate">
                                    {option.label}
                                </span>
                                {current && (
                                    <Icon icon={Tick02Icon} size="sm" />
                                )}
                            </button>
                        </li>
                    );
                })}
            </ul>
        </ResultDialog>
    );
}
