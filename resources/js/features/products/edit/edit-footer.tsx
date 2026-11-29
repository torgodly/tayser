import { Tick02Icon } from '@hugeicons/core-free-icons';
import { useTranslation } from 'react-i18next';

import { Button } from '@/components/ui/button';
import { Icon } from '@/components/ui/icon';
import { formatDate } from '@/lib/format';

/**
 * The MW-2.1 footer (4103:41129): «حفظ» and «إلغاء» at the start, «آخر تعديل: …» (who and when, from the audit) and
 * «أرشفة المنتج» in Text/Danger at the end.
 */
export function EditFooter({
    lastEdited,
    processing,
    onSave,
    onCancel,
    onArchive,
}: {
    lastEdited: { by: string; at: string } | null;
    processing: boolean;
    onSave: () => void;
    onCancel: () => void;
    onArchive: (() => void) | null;
}) {
    const { t, i18n } = useTranslation('products');

    return (
        <>
            <Button loading={processing} onClick={onSave}>
                {t('edit.save')}
                <Icon icon={Tick02Icon} />
            </Button>
            <Button variant="outline" onClick={onCancel}>
                {t('edit.cancel')}
            </Button>
            <span className="flex-1" />
            {lastEdited !== null && (
                <p className="text-xs text-muted-foreground">
                    {t('edit.last_edited', {
                        by: lastEdited.by,
                        at: formatDate(lastEdited.at, i18n.language, {
                            dateStyle: 'medium',
                            timeStyle: 'short',
                        }),
                    })}
                </p>
            )}
            {onArchive !== null && (
                <Button
                    variant="outline"
                    className="text-destructive-subtle-foreground"
                    onClick={onArchive}
                >
                    {t('edit.archive')}
                </Button>
            )}
        </>
    );
}
