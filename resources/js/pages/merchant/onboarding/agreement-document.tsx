import { useTranslation } from 'react-i18next';

import {
    LegalDocument,
    type LegalSection,
} from '@/features/legal/legal-document';
import {
    AgreementTermsCard,
    type AgreementTerms,
} from '@/features/onboarding/agreement-terms';
import { formatPercent } from '@/lib/format';

/** The merchant agreement opened from MW-0.5 «اتفاقية التاجر»: printable, with the approved terms filled in. */
export default function AgreementDocument({
    terms,
    store,
    legal_name,
    cr_number,
}: {
    terms: AgreementTerms;
    store: string | null;
    legal_name: string | null;
    cr_number: string | null;
}) {
    const { t, i18n } = useTranslation('legal');
    const { t: onboarding } = useTranslation('onboarding');
    const sections = t('agreement.sections', {
        returnObjects: true,
        rate: formatPercent(terms.rate_bps / 100, i18n.language),
        banks: terms.banks.join(onboarding('agreement.list_separator')),
    }) as LegalSection[];

    return (
        <LegalDocument
            title={t('agreement.title')}
            intro={t('agreement.parties', {
                legal: legal_name ?? '',
                cr: cr_number ?? '',
                store: store ?? '',
            })}
            sections={sections}
        >
            <AgreementTermsCard terms={terms} />
        </LegalDocument>
    );
}
