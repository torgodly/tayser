import { MoreHorizontalIcon } from '@hugeicons/core-free-icons';
import { useTranslation } from 'react-i18next';

import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Icon, type IconProps } from '@/components/ui/icon';

export type RowAction = {
    label: string;
    icon?: IconProps['icon'];
    onSelect: () => void;
    destructive?: boolean;
};

type RowActionsProps = {
    /** Names the row in the trigger's label ("إجراءات الطلب TS-10482"). */
    rowLabel: string;
    actions: RowAction[];
};

/**
 * Table Cell Type=Actions (2110:630): the ghost 32 px more-horizontal button at the row's inline end, opening a menu.
 * Destructive actions come last after a separator, in Text/Danger.
 */
export function RowActions({ rowLabel, actions }: RowActionsProps) {
    const { t } = useTranslation('ui');
    const safe = actions.filter((action) => action.destructive !== true);
    const destructive = actions.filter((action) => action.destructive === true);
    const item = (action: RowAction) => (
        <DropdownMenuItem
            key={action.label}
            variant={action.destructive === true ? 'destructive' : 'default'}
            onClick={action.onSelect}
        >
            {action.icon !== undefined && <Icon icon={action.icon} />}
            {action.label}
        </DropdownMenuItem>
    );

    return (
        <DropdownMenu>
            <DropdownMenuTrigger
                render={
                    <Button
                        variant="ghost"
                        size="icon-sm"
                        aria-label={t('table.actions', { name: rowLabel })}
                    />
                }
            >
                <Icon icon={MoreHorizontalIcon} />
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end" className="min-w-44">
                {safe.map(item)}
                {safe.length > 0 && destructive.length > 0 && (
                    <DropdownMenuSeparator />
                )}
                {destructive.map(item)}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
