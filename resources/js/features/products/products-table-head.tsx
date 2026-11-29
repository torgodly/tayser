import {
    CheckmarkCircle02Icon,
    Layers01Icon,
    Money03Icon,
    PackageIcon,
    ViewIcon,
} from '@hugeicons/core-free-icons';
import { useTranslation } from 'react-i18next';

import { Checkbox } from '@/components/ui/checkbox';
import { Icon, type IconProps } from '@/components/ui/icon';
import { TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { cn } from '@/lib/utils';

const head = 'h-13 bg-surface text-sm text-foreground-secondary';

function Heading({
    icon,
    label,
    className,
}: {
    icon: IconProps['icon'];
    label: string;
    className?: string;
}) {
    return (
        <TableHead className={cn(head, className)}>
            <span className="flex items-center gap-2">
                <Icon icon={icon} size={18} className="text-icon-secondary" />
                {label}
            </span>
        </TableHead>
    );
}

/**
 * The MW-2.0 table header (4103:41392): select-all, then المنتج, الفئة, سعرك, المتاح للبيع, التقسيط
 * and الظهور, each with its 18 px icon, and the edit column.
 */
export function ProductsTableHead({
    selection,
    editable,
}: {
    selection: {
        all: boolean;
        some: boolean;
        toggle: (on: boolean) => void;
    } | null;
    editable: boolean;
}) {
    const { t } = useTranslation('products');

    return (
        <TableHeader>
            <TableRow>
                {selection !== null && (
                    <TableHead className={cn(head, 'w-14')}>
                        <Checkbox
                            aria-label={t('table.select_all')}
                            checked={selection.all}
                            indeterminate={selection.some}
                            onCheckedChange={selection.toggle}
                        />
                    </TableHead>
                )}
                <Heading icon={PackageIcon} label={t('table.product')} />
                <Heading
                    icon={Layers01Icon}
                    label={t('table.category')}
                    className="w-30"
                />
                <Heading
                    icon={Money03Icon}
                    label={t('table.price')}
                    className="w-32.5"
                />
                <Heading
                    icon={PackageIcon}
                    label={t('table.available')}
                    className="w-27.5"
                />
                <Heading
                    icon={CheckmarkCircle02Icon}
                    label={t('table.installments')}
                    className="w-27.5"
                />
                <Heading
                    icon={ViewIcon}
                    label={t('table.visibility')}
                    className="w-25"
                />
                {editable && (
                    <TableHead className={cn(head, 'w-14')}>
                        <span className="sr-only">{t('table.actions')}</span>
                    </TableHead>
                )}
            </TableRow>
        </TableHeader>
    );
}
