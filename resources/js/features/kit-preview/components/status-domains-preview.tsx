import { useTranslation } from 'react-i18next';

import { StatusBadge } from '@/components/status-badge';
import { statusTones, type StatusDomain } from '@/components/status-tones';
import {
    PreviewRow,
    PreviewSection,
} from '@/features/kit-preview/components/preview-section';

const domains = Object.keys(statusTones) as StatusDomain[];

/** Every domain status enum on its canonical Status Badge tone (status-tones.ts), labelled from the server's words. */
export function StatusDomainsPreview() {
    const { t } = useTranslation('kit');

    return (
        <PreviewSection
            id="status-domains"
            title={t('sections.status_domains')}
            figmaNode="2112:141"
        >
            {domains.map((domain) => (
                <PreviewRow key={domain} label={domain}>
                    {Object.keys(statusTones[domain]).map((status) => (
                        <StatusBadge
                            key={status}
                            domain={domain}
                            status={status}
                        />
                    ))}
                </PreviewRow>
            ))}
        </PreviewSection>
    );
}
