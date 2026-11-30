import type { ReactNode } from 'react';

import { DetailRow, DetailSection } from '@/components/detail-sheet';
import { ResultDialog } from '@/components/result-dialog';
import { Button } from '@/components/ui/button';
import { FormMessage } from '@/components/form-message';

/**
 * A destructive confirmation that states its impact (MW-2.1 «أرشفة المنتج» 4133:44594, MW-2.4 «إيقاف الباقة»
 * 4133:43962): the title with the close, a Body/MD description, Detail Rows of what it touches, then the danger
 * action and «تراجع» stacked full width.
 */
export function ImpactDialog({
    title,
    description,
    rows,
    confirmLabel,
    cancelLabel,
    processing,
    error,
    onConfirm,
    onClose,
}: {
    title: string;
    description: string;
    rows: { label: string; value: ReactNode }[];
    confirmLabel: string;
    cancelLabel: string;
    processing: boolean;
    error?: string | null;
    onConfirm: () => void;
    onClose: () => void;
}) {
    return (
        <ResultDialog
            alert
            title={title}
            open
            onOpenChange={(open) => !open && onClose()}
            actions={
                <>
                    <Button
                        size="xl"
                        variant="destructive"
                        loading={processing}
                        onClick={onConfirm}
                    >
                        {confirmLabel}
                    </Button>
                    <Button size="xl" variant="ghost" onClick={onClose}>
                        {cancelLabel}
                    </Button>
                </>
            }
        >
            <p className="text-sm text-foreground-secondary">{description}</p>
            <DetailSection>
                {rows.map((row) => (
                    <DetailRow key={row.label} label={row.label}>
                        {row.value}
                    </DetailRow>
                ))}
            </DetailSection>
            {error !== undefined && error !== null && (
                <FormMessage>{error}</FormMessage>
            )}
        </ResultDialog>
    );
}
