import { useTranslation } from 'react-i18next';

import {
    LegalDocument,
    type LegalSection,
} from '@/features/legal/legal-document';

/** «شروط تيسير شوب للتجار», linked from the application's consents (MW-0.4 8.2). Placeholder text for the owner. */
export default function Terms() {
    const { t } = useTranslation('legal');

    return (
        <LegalDocument
            title={t('terms.title')}
            sections={
                t('terms.sections', { returnObjects: true }) as LegalSection[]
            }
        />
    );
}
