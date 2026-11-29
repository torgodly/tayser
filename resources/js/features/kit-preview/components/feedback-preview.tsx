import { useTranslation } from 'react-i18next';
import { toast } from '@/components/ui/sonner';

import { Banner, BannerAction } from '@/components/banner';
import {
    Alert,
    AlertAction,
    AlertActions,
    AlertDescription,
    AlertTitle,
} from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import {
    PreviewRow,
    PreviewSection,
} from '@/features/kit-preview/components/preview-section';

const tones = ['info', 'success', 'warning', 'danger'] as const;
const bannerTones = ['brand', 'warning', 'danger', 'info'] as const;

/** Alert (315:77), Toast (315:93, sonner) and Banner (315:130). */
export function FeedbackPreview() {
    const { t } = useTranslation('kit');

    return (
        <>
            <PreviewSection
                id="alerts"
                title={t('sections.alerts')}
                figmaNode="315:77"
            >
                {tones.map((tone) => (
                    <PreviewRow key={tone} label={tone}>
                        <Alert
                            tone={tone}
                            className="w-140"
                            onClose={() => undefined}
                        >
                            <AlertTitle>{t('sample.alert_title')}</AlertTitle>
                            <AlertDescription>
                                {t('sample.alert_description')}
                            </AlertDescription>
                            <AlertActions>
                                <AlertAction>
                                    {t('sample.alert_primary')}
                                </AlertAction>
                                <AlertAction variant="secondary">
                                    {t('sample.alert_secondary')}
                                </AlertAction>
                            </AlertActions>
                        </Alert>
                        <Alert
                            tone={tone}
                            layout="inline"
                            className="w-140"
                            onClose={() => undefined}
                        >
                            <AlertTitle>{t('sample.alert_title')}</AlertTitle>
                        </Alert>
                    </PreviewRow>
                ))}
            </PreviewSection>
            <PreviewSection
                id="toasts"
                title={t('sections.toasts')}
                figmaNode="315:93"
            >
                <PreviewRow label="neutral · success · danger">
                    <Button
                        variant="outline"
                        onClick={() =>
                            toast.info(t('sample.toast_neutral'), {
                                action: {
                                    label: t('sample.toast_undo'),
                                    onClick: () => undefined,
                                },
                            })
                        }
                    >
                        {t('sample.toast_neutral')}
                    </Button>
                    <Button
                        variant="outline"
                        onClick={() =>
                            toast.success(t('sample.toast_success'), {
                                action: {
                                    label: t('sample.toast_undo'),
                                    onClick: () => undefined,
                                },
                            })
                        }
                    >
                        {t('sample.toast_success')}
                    </Button>
                    <Button
                        variant="outline"
                        onClick={() =>
                            toast.error(t('sample.toast_error'), {
                                action: {
                                    label: t('sample.toast_retry'),
                                    onClick: () => undefined,
                                },
                            })
                        }
                    >
                        {t('sample.toast_retry')}
                    </Button>
                </PreviewRow>
            </PreviewSection>
            <PreviewSection
                id="banners"
                title={t('sections.banners')}
                figmaNode="315:130"
            >
                {bannerTones.map((tone) => (
                    <Banner
                        key={tone}
                        tone={tone}
                        onClose={() => undefined}
                        action={
                            <BannerAction>
                                {t(`sample.banner_${tone}_action`)}
                            </BannerAction>
                        }
                    >
                        {t(`sample.banner_${tone}`)}
                    </Banner>
                ))}
            </PreviewSection>
        </>
    );
}
