import { useTranslation } from 'react-i18next';

import { EmptyState } from '@/components/empty-state';
import { Button } from '@/components/ui/button';

type PageErrorPanelProps = {
    onRetry: () => void;
};

/** The page-sized «حدث خطأ غير متوقع» error state with a Retry button, shown when the page content fails to render. */
export function PageErrorPanel({ onRetry }: PageErrorPanelProps) {
    const { t } = useTranslation('shell');

    return (
        <div role="alert">
            <EmptyState
                kind="error"
                size="page"
                title={t('page_error.title')}
                description={t('page_error.description')}
                action={
                    <Button type="button" onClick={onRetry}>
                        {t('page_error.retry')}
                    </Button>
                }
            />
        </div>
    );
}
