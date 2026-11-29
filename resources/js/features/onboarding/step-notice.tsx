import {
    AiScanIcon,
    AlertCircleIcon,
    CalendarRemove01Icon,
    Store01Icon,
} from '@hugeicons/core-free-icons';
import { Link } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

import { ResultPanel } from '@/components/result-panel';
import { SupportLink } from '@/components/support-link';
import { Button, buttonVariants } from '@/components/ui/button';
import { FilePickButton } from '@/features/onboarding/file-pick-button';
import { OnboardingFrame } from '@/features/onboarding/onboarding-frame';
import type { StepRefusal } from '@/features/onboarding/types';
import { formatDate } from '@/lib/format';
import merchant from '@/routes/merchant';

type StepNoticeProps = {
    refusal: StepRefusal;
    /** Which reading failed: the register (step 1) or the passport (step 3). */
    subject?: 'register' | 'passport';
    /** «إدخال البيانات يدوياً» / «تعديل الحساب»: back to the step's form. */
    onDismiss: () => void;
    /** «إعادة التصوير» / «تصوير جواز آخر»: a new photo for the step's reading. */
    onPick?: (file: File) => void;
    uploading?: boolean;
};

/**
 * A step's refusal screen (MW-0.4 «تعذّرت قراءة السجل» 4128:40298, «السجل مسجّل مسبقاً» 40515, «تعذّرت قراءة
 * الجواز» 40573, «الجواز منتهي الصلاحية» 40631, «الحساب لا يطابق» 40963): the Result block and its way forward.
 */
export function StepNotice({
    refusal,
    subject = 'register',
    onDismiss,
    onPick,
    uploading = false,
}: StepNoticeProps) {
    const { t, i18n } = useTranslation('onboarding');
    const retake = (label: string) =>
        onPick === undefined ? null : (
            <FilePickButton
                onPick={onPick}
                loading={uploading}
                variant="default"
                size="lg"
            >
                {label}
            </FilePickButton>
        );
    const manual = (label: string) => (
        <Button variant="ghost" size="lg" onClick={onDismiss}>
            {label}
        </Button>
    );

    const screens: Record<string, Parameters<typeof ResultPanel>[0]> = {
        document_unreadable: {
            tone: 'warning',
            icon: AiScanIcon,
            title: t(`${subject}.unreadable_title`),
            description: t(`${subject}.unreadable_description`),
            actions: (
                <>
                    {retake(t('retake_photo'))}
                    {manual(t('manual_entry'))}
                </>
            ),
        },
        cr_already_registered: {
            tone: 'danger',
            icon: Store01Icon,
            title: t('register.duplicate_title'),
            description: t('register.duplicate_description', {
                cr: refusal.cr_number,
            }),
            actions: (
                <>
                    <Link
                        href={merchant.login()}
                        className={buttonVariants({ size: 'lg' })}
                    >
                        {t('phone.sign_in')}
                    </Link>
                    <SupportLink />
                </>
            ),
        },
        passport_expired: {
            tone: 'danger',
            icon: CalendarRemove01Icon,
            title: t('passport.expired_title'),
            description: t('passport.expired_description', {
                date:
                    refusal.expires_on === undefined
                        ? ''
                        : formatDate(refusal.expires_on, i18n.language, {
                              dateStyle: 'long',
                          }),
            }),
            actions:
                retake(t('passport.another')) ?? manual(t('passport.another')),
        },
        holder_mismatch: {
            tone: 'danger',
            icon: AlertCircleIcon,
            title: t('account.mismatch_title'),
            description: t('account.mismatch_description', {
                holder: refusal.holder_name,
                legal: refusal.legal_name,
            }),
            actions: (
                <>
                    <Button size="lg" onClick={onDismiss}>
                        {t('account.edit')}
                    </Button>
                    <SupportLink />
                </>
            ),
        },
    };
    const screen = screens[refusal.reason];

    return (
        <OnboardingFrame
            title={screen?.title ?? t('brand.title')}
            variant="review"
        >
            {screen !== undefined && (
                <ResultPanel layout="screen" {...screen} live />
            )}
        </OnboardingFrame>
    );
}
