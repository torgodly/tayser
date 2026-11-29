import { Location01Icon } from '@hugeicons/core-free-icons';
import { useTranslation } from 'react-i18next';

import { Badge } from '@/components/ui/badge';
import { Icon } from '@/components/ui/icon';
import type { Branch } from '@/features/onboarding/types';

/**
 * One branch of the application (MW-0.4 step 4 «Branch» 4106:18846): Component/Mobile/Card-Bg, p16, radius 16, gap 4;
 * the name (Body/LG/Bold) with «رئيسي» (Tag · Styled success) on the first branch or the location icon on the others,
 * and «المدينة · العنوان» (Body/SM/Regular, Text/Secondary). Opens the branch to edit it.
 */
export function BranchCard({
    branch,
    main,
    onEdit,
}: {
    branch: Branch;
    main: boolean;
    onEdit: () => void;
}) {
    const { t } = useTranslation('onboarding');

    return (
        <button
            type="button"
            onClick={onEdit}
            className="flex w-full flex-col items-start gap-1 rounded-xl bg-subtle p-4 text-start outline-none hover:bg-hover focus-visible:shadow-focus"
        >
            <span className="flex w-full items-center justify-between gap-2">
                <span className="text-base font-bold text-foreground">
                    {branch.name}
                </span>
                {main ? (
                    <Badge tone="success">{t('branches.main')}</Badge>
                ) : (
                    <Icon
                        icon={Location01Icon}
                        size={18}
                        className="text-icon-secondary"
                    />
                )}
            </span>
            <span className="text-xs text-foreground-secondary">
                {t('branches.line', {
                    city: branch.city,
                    address: branch.address,
                })}
            </span>
        </button>
    );
}
