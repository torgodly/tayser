import { useTranslation } from 'react-i18next';

import {
    LegalDocument,
    type LegalSection,
} from '@/features/legal/legal-document';

/** «سياسة الخصوصية», linked from the application's consents (MW-0.4 8.2). Placeholder text for the owner. */
export default function Privacy() {
    const { t } = useTranslation('legal');

    return (
        <LegalDocument
            title={t('privacy.title')}
            sections={
                t('privacy.sections', { returnObjects: true }) as LegalSection[]
            }
        />
    );
}
