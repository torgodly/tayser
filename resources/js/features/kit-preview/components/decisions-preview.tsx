import { useTranslation } from 'react-i18next';

import { ApprovalBanner } from '@/components/approval-banner';
import { BannerAction } from '@/components/banner';
import { ConfirmDialog } from '@/components/confirm-dialog';
import {
    DetailRow,
    DetailSection,
    DetailSheet,
} from '@/components/detail-sheet';
import { MoneyText } from '@/components/money-text';
import { SensitiveValue } from '@/components/sensitive-value';
import { StatusBadge } from '@/components/status-badge';
import { Timeline } from '@/components/timeline';
import { Button } from '@/components/ui/button';
import {
    PreviewRow,
    PreviewSection,
} from '@/features/kit-preview/components/preview-section';
import { sampleTimeline } from '@/features/kit-preview/lib/sample-composites';

const reveal = (value: string) => () =>
    new Promise<string>((resolve) =>
        window.setTimeout(() => resolve(value), 400),
    );

/** DetailSheet, ConfirmDialog presets (with a required reason), ApprovalBanner and SensitiveValue. */
export function DecisionsPreview() {
    const { t } = useTranslation('kit');

    return (
        <PreviewSection
            id="decisions"
            title={t('sections.decisions')}
            figmaNode="319:347"
        >
            <PreviewRow label="detail sheet · overlay header 483:90">
                <DetailSheet
                    trigger={
                        <Button variant="outline">
                            {t('sample.open_details')}
                        </Button>
                    }
                    title="الطلب TS-10482"
                    subtitle="سالم أحمد الورفلي · طرابلس"
                    badges={<StatusBadge domain="order_status" status="new" />}
                    actions={
                        <>
                            <Button>{t('sample.accept')}</Button>
                            <Button variant="secondary">
                                {t('sample.request_docs')}
                            </Button>
                            <Button variant="destructive">
                                {t('sample.reject')}
                            </Button>
                        </>
                    }
                >
                    <DetailSection title={t('sample.order_data')}>
                        <DetailRow label="المنتج">غسالة LG 9 كيلو</DetailRow>
                        <DetailRow label="القيمة">
                            <MoneyText dirham={4_500_000} />
                        </DetailRow>
                        <DetailRow label="الخطة">
                            <bdi>12 × 375.00 د.ل</bdi>
                        </DetailRow>
                        <DetailRow label="الرقم الوطني">
                            <SensitiveValue
                                label="الرقم الوطني"
                                masked="1199 •••• 4410"
                                onReveal={reveal('119920014410')}
                            />
                        </DetailRow>
                    </DetailSection>
                    <DetailSection title={t('sample.history')}>
                        <Timeline events={sampleTimeline} />
                    </DetailSection>
                </DetailSheet>
                <ConfirmDialog
                    trigger={<Button>{t('sample.confirm_open')}</Button>}
                    title="قبول الطلب TS-10482؟"
                    description="نُبلغ الزبون بالقبول، وتبدأ مهلة التجهيز 24 ساعة."
                    confirmLabel="قبول الطلب"
                    cancelLabel="تراجع"
                    onConfirm={() => undefined}
                />
                <ConfirmDialog
                    trigger={
                        <Button variant="destructive">
                            {t('sample.reject_open')}
                        </Button>
                    }
                    tone="danger"
                    title="رفض طلب سالم الورفلي؟"
                    description="يُبلَّغ الزبون بالسبب، ولا يمكن التراجع عن الرفض."
                    confirmLabel="رفض الطلب"
                    cancelLabel="تراجع"
                    reason={{
                        label: 'سبب الرفض',
                        minLength: 10,
                        error: 'اكتب سببًا من 10 أحرف على الأقل.',
                        placeholder: 'مثال: المنتج غير متوفر في الفرع',
                    }}
                    onConfirm={() => undefined}
                />
            </PreviewRow>
            <PreviewRow label="approval banner · banner warning 315:130">
                <ApprovalBanner
                    className="w-full"
                    requestedBy="محمد الحاسي"
                    requestedAt="منذ ساعتين"
                    approver="مدير الفرع"
                    action={<BannerAction>{t('sample.review')}</BannerAction>}
                />
            </PreviewRow>
            <PreviewRow label="sensitive value · salary">
                <SensitiveValue
                    label="المرتب"
                    masked="•,••• د.ل"
                    onReveal={reveal('2,400.00 د.ل')}
                />
            </PreviewRow>
        </PreviewSection>
    );
}
