import { useTranslation } from 'react-i18next';

import { StepRail } from '@/components/step-rail';
import { Stepper } from '@/components/stepper';
import { Timeline } from '@/components/timeline';
import {
    PreviewRow,
    PreviewSection,
} from '@/features/kit-preview/components/preview-section';
import {
    sampleTimeline,
    sampleWizard,
} from '@/features/kit-preview/lib/sample-composites';

const steps = ['البيانات الشخصية', 'صورة الهوية', 'الدخل', 'التوقيع'];

/** Steps (317:188) at each current step, Step Rail · Shell (483:145) and Timeline Step (334:280). */
export function ProgressFlowsPreview() {
    const { t } = useTranslation('kit');

    return (
        <PreviewSection
            id="steps"
            title={t('sections.steps')}
            figmaNode="317:188"
        >
            {[0, 1, 2, 3].map((current) => (
                <PreviewRow
                    key={current}
                    label={`steps · current ${current + 1}`}
                >
                    <Stepper
                        className="w-full max-w-180"
                        steps={steps}
                        current={current}
                    />
                </PreviewRow>
            ))}
            <div className="flex flex-wrap gap-12">
                <PreviewRow label="step rail · 483:145">
                    <StepRail steps={sampleWizard} />
                </PreviewRow>
                <PreviewRow label="timeline · 334:280">
                    <Timeline className="w-90" events={sampleTimeline} />
                </PreviewRow>
            </div>
        </PreviewSection>
    );
}
