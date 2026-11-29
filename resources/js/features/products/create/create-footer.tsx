import { SentIcon } from '@hugeicons/core-free-icons';
import { useTranslation } from 'react-i18next';

import { Button } from '@/components/ui/button';
import { Icon } from '@/components/ui/icon';

/** The MW-2.2 footer (4103:42271): «نشر المنتج» and «حفظ كمسودة» at the start, «يُنشر فوراً، ويمكنك التعديل لاحقاً» at the end. */
export function CreateFooter({
    processing,
    onPublish,
    onDraft,
}: {
    processing: boolean;
    onPublish: () => void;
    onDraft: () => void;
}) {
    const { t } = useTranslation('products');

    return (
        <>
            <Button loading={processing} onClick={onPublish}>
                {t('create.publish')}
                <Icon icon={SentIcon} />
            </Button>
            <Button variant="outline" disabled={processing} onClick={onDraft}>
                {t('create.draft')}
            </Button>
            <span className="flex-1" />
            <p className="text-xs text-muted-foreground">
                {t('create.publish_hint')}
            </p>
        </>
    );
}
