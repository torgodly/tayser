import { useState } from 'react';
import { useTranslation } from 'react-i18next';

import {
    EmptyStatePreset,
    type EmptyPreset,
} from '@/components/empty-state-preset';
import { FileList } from '@/components/file-list';
import { OtpBlock } from '@/components/otp-block';
import { DraftFormSample } from '@/features/kit-preview/components/draft-form-sample';
import {
    PreviewRow,
    PreviewSection,
} from '@/features/kit-preview/components/preview-section';

const presets: EmptyPreset[] = [
    'list',
    'no_results',
    'filtered',
    'offline',
    'error',
    'notifications',
    'conversations',
    'documents',
    'no_access',
    'coming_soon',
];

/** OTP verification block (306:198), the document FileList (327:139) and the EmptyState presets (317:253). */
export function FormsStatesPreview() {
    const { t } = useTranslation('kit');
    const [code, setCode] = useState('');

    return (
        <PreviewSection
            id="otp-block"
            title={t('sections.otp_block')}
            figmaNode="306:168"
        >
            <div className="flex flex-wrap items-start gap-10">
                <PreviewRow label="otp block">
                    <div data-kit-sample="otp-block" className="w-90">
                        <OtpBlock
                            title="تأكيد الدخول من جهاز جديد"
                            target="092 *** 4410"
                            value={code}
                            onChange={setCode}
                            onResend={() => undefined}
                        />
                    </div>
                </PreviewRow>
                <PreviewRow label="otp block · error">
                    <div className="w-90">
                        <OtpBlock
                            title="رمز الاستلام"
                            target="091 *** 5678"
                            value="482913"
                            onChange={() => undefined}
                            error="الرمز غير مطابق. بقيت محاولتان."
                        />
                    </div>
                </PreviewRow>
                <PreviewRow label="form draft · useDraftForm">
                    <div className="w-90">
                        <DraftFormSample />
                    </div>
                </PreviewRow>
                <PreviewRow label="file list">
                    <FileList
                        className="w-100"
                        label="مستندات الطلب"
                        files={[
                            {
                                id: 'f1',
                                name: 'صورة-الهوية.jpg',
                                state: 'done',
                                meta: '1.2 ميجا',
                                onRemove: () => undefined,
                            },
                            {
                                id: 'f2',
                                name: 'كشف-المرتب.pdf',
                                state: 'uploading',
                                progress: 64,
                                onCancel: () => undefined,
                            },
                            {
                                id: 'f3',
                                name: 'عقد-البيع.pdf',
                                state: 'error',
                                meta: 'الملف أكبر من 5 ميجا',
                                onRetry: () => undefined,
                            },
                        ]}
                    />
                </PreviewRow>
            </div>
            <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                {presets.map((preset) => (
                    <PreviewRow key={preset} label={`empty · ${preset}`}>
                        <EmptyStatePreset
                            preset={preset}
                            className="w-full rounded-xl border border-border-subtle"
                        />
                    </PreviewRow>
                ))}
            </div>
        </PreviewSection>
    );
}
