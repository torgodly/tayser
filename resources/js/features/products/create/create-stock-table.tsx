import { Building03Icon, PackageIcon } from '@hugeicons/core-free-icons';
import { useTranslation } from 'react-i18next';

import { Icon } from '@/components/ui/icon';
import { Input } from '@/components/ui/input';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';

import type { NamedRef } from '../types';

/**
 * The new product's quantity per branch (MW-2.2 4103:42271): الفرع | الكمية, one field per branch the staff member
 * may stock (the owner every branch, a branch manager theirs).
 */
export function CreateStockTable({
    branches,
    quantities,
    onChange,
}: {
    branches: NamedRef[];
    quantities: Record<string, string>;
    onChange: (branch: string, quantity: string) => void;
}) {
    const { t } = useTranslation('products');

    return (
        <div className="overflow-hidden rounded-xl border border-border">
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead className="h-13 bg-surface">
                            <span className="flex items-center gap-2">
                                <Icon
                                    icon={Building03Icon}
                                    size={18}
                                    className="text-icon-secondary"
                                />
                                {t('create.branch')}
                            </span>
                        </TableHead>
                        <TableHead className="h-13 w-32 border-s border-border-subtle bg-surface">
                            <span className="flex items-center gap-2">
                                <Icon
                                    icon={PackageIcon}
                                    size={18}
                                    className="text-icon-secondary"
                                />
                                {t('create.quantity')}
                            </span>
                        </TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {branches.map((branch) => (
                        <TableRow key={branch.public_id} className="h-16">
                            <TableCell className="font-medium">
                                {branch.name}
                            </TableCell>
                            <TableCell className="border-s border-border-subtle">
                                <Input
                                    type="number"
                                    inputMode="numeric"
                                    dir="ltr"
                                    min={0}
                                    className="h-9 w-20"
                                    aria-label={t('create.quantity_at', {
                                        branch: branch.name,
                                    })}
                                    value={quantities[branch.public_id] ?? '0'}
                                    onChange={(event) =>
                                        onChange(
                                            branch.public_id,
                                            event.currentTarget.value,
                                        )
                                    }
                                />
                            </TableCell>
                        </TableRow>
                    ))}
                </TableBody>
            </Table>
        </div>
    );
}
