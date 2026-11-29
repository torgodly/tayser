import type { ReactNode } from 'react';
import { useTranslation } from 'react-i18next';

import { Skeleton } from '@/components/ui/skeleton';
import { TableCell, TableRow } from '@/components/ui/table';

type DataTableStateRowsProps = {
    columns: number;
    loading: boolean;
    loadingRows: number;
    empty: ReactNode;
};

/**
 * The DataTable's loading and empty bodies: skeleton rows shaped like the table (h64 cells, no fake numbers, announced
 * as loading), or one full-width row holding the empty state (a section-size EmptyState preset).
 */
export function DataTableStateRows({
    columns,
    loading,
    loadingRows,
    empty,
}: DataTableStateRowsProps) {
    const { t } = useTranslation('ui');

    if (loading) {
        return Array.from({ length: loadingRows }, (_, row) => (
            <TableRow key={row} aria-busy="true">
                {Array.from({ length: columns }, (_, cell) => (
                    <TableCell key={cell} className="h-16">
                        <Skeleton className="h-3 w-full max-w-30 rounded-sm" />
                        {row === 0 && cell === 0 && (
                            <span className="sr-only">{t('loading')}</span>
                        )}
                    </TableCell>
                ))}
            </TableRow>
        ));
    }

    return (
        <TableRow className="hover:bg-transparent">
            <TableCell
                colSpan={columns}
                className="h-auto py-6 whitespace-normal"
            >
                {empty}
            </TableCell>
        </TableRow>
    );
}
