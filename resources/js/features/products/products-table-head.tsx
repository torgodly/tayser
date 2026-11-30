import {
    CheckmarkCircle02Icon,
    Layers01Icon,
    Money03Icon,
    PackageIcon,
    ViewIcon,
} from '@hugeicons/core-free-icons';
import { useTranslation } from 'react-i18next';

import { DataTableSortHeader } from '@/components/data-table-sort-header';
import { Checkbox } from '@/components/ui/checkbox';
import { Icon, type IconProps } from '@/components/ui/icon';
import { TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { cn } from '@/lib/utils';

import type { ProductSort } from './types';

const head = 'h-13 bg-surface text-sm text-foreground-secondary';

/** The columns Figma fixes (4103:41392); الفئة and التقسيط give way below 1280 so the row never scrolls. */
export const columns = {
    select: '[&:has([role=checkbox])]:w-14',
    category: 'hidden w-30 xl:table-cell',
    price: 'w-32.5 [&>button]:flex',
    available: 'w-27.5',
    installments: 'hidden w-27.5 xl:table-cell',
    visibility: 'w-25 px-3',
    edit: 'w-14',
} as const;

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
        <TableHead scope="col" className={cn(head, className)}>
            <span className="flex items-center gap-2">
                <Icon icon={icon} size={18} className="text-icon-secondary" />
                {label}
            </span>
        </TableHead>
    );
}

/**
 * The MW-2.0 table header (4103:41392): select-all, then المنتج, الفئة, سعرك (sortable, Text/Primary while sorted),
 * المتاح للبيع, التقسيط and الظهور, each with its 18 px icon, and the edit column.
 */
export function ProductsTableHead({
    selection,
    editable,
    sort,
    onSort,
}: {
    selection: {
        all: boolean;
        some: boolean;
        toggle: (on: boolean) => void;
    } | null;
    editable: boolean;
    sort: ProductSort | null;
    onSort: (sort: ProductSort | null) => void;
}) {
    const { t } = useTranslation('products');

    return (
        <TableHeader>
            <TableRow>
                {selection !== null && (
                    <TableHead scope="col" className={cn(head, columns.select)}>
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
                    className={columns.category}
                />
                <DataTableSortHeader
                    sortable
                    sorted={
                        sort === null
                            ? false
                            : sort === 'price'
                              ? 'asc'
                              : 'desc'
                    }
                    onSort={() =>
                        onSort(
                            sort === null
                                ? '-price'
                                : sort === '-price'
                                  ? 'price'
                                  : null,
                        )
                    }
                    className={cn(head, columns.price)}
                >
                    <span
                        className={cn(
                            'flex items-center gap-2',
                            sort !== null && 'text-foreground',
                        )}
                    >
                        <Icon
                            icon={Money03Icon}
                            size={18}
                            className="text-icon-secondary"
                        />
                        {t('table.price')}
                    </span>
                </DataTableSortHeader>
                <Heading
                    icon={PackageIcon}
                    label={t('table.available')}
                    className={columns.available}
                />
                <Heading
                    icon={CheckmarkCircle02Icon}
                    label={t('table.installments')}
                    className={columns.installments}
                />
                <Heading
                    icon={ViewIcon}
                    label={t('table.visibility')}
                    className={columns.visibility}
                />
                {editable && (
                    <TableHead scope="col" className={cn(head, columns.edit)}>
                        <span className="sr-only">{t('table.actions')}</span>
                    </TableHead>
                )}
            </TableRow>
        </TableHeader>
    );
}
