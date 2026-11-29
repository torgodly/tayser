import { Notification03Icon } from '@hugeicons/core-free-icons';
import { useTranslation } from 'react-i18next';

import { ChatBubble } from '@/components/chat-bubble';
import { ConversationRow } from '@/components/conversation-row';
import { NotificationCard } from '@/components/notification-card';
import { NotificationsPopover } from '@/components/notifications-popover';
import { Button } from '@/components/ui/button';
import { Icon } from '@/components/ui/icon';
import {
    PreviewRow,
    PreviewSection,
} from '@/features/kit-preview/components/preview-section';

const types = ['message', 'success', 'warning', 'danger', 'info'] as const;

const feed = [
    {
        id: 'n1',
        type: 'message',
        title: 'طلب جديد TS-10532',
        description: 'سالم الورفلي · غسالة LG 9 كيلو',
        time: 'منذ 5 دقائق',
        unread: true,
    },
    {
        id: 'n2',
        type: 'success',
        title: 'حوّل المصرف أقساط أكتوبر',
        description: '54,780.00 د.ل إلى حساب المتجر',
        time: '9:05 ص',
        unread: true,
    },
    {
        id: 'n3',
        type: 'warning',
        title: 'منتج قارب على النفاد',
        description: 'سامسونج A55: بقيت قطعتان',
        time: 'أمس',
        unread: false,
    },
] as const;

/** Chat (557:63453) bubbles and inbox rows; Notification Card (2184:740) Card/Toast × type; the notifications popover. */
export function MessagesPreview() {
    const { t } = useTranslation('kit');

    return (
        <PreviewSection
            id="messages"
            title={t('sections.messages')}
            figmaNode="557:63453"
        >
            <div className="flex flex-wrap items-start gap-8">
                <PreviewRow label="chat bubble · 518:35871">
                    <div
                        data-kit-sample="chat"
                        className="flex w-110 flex-col gap-3"
                    >
                        <ChatBubble
                            side="them"
                            sender="فريق المصرف"
                            message="وصلنا كشف المرتب، نراجعه الآن."
                            time="10:24 ص"
                        />
                        <ChatBubble
                            side="me"
                            message="تمام، الزبون سالم الورفلي ينتظر الرد اليوم."
                            sender="أنا · محل الريادة"
                            time="10:26 ص"
                            read
                        />
                        <ChatBubble
                            side="them"
                            message="نرفق نموذج الموافقة."
                            time="10:25 ص"
                            attachment={{
                                name: 'موافقة-TS-10482.pdf',
                                size: '180 ك.ب',
                                href: '#',
                            }}
                        />
                        <ChatBubble
                            side="me"
                            message="أرفقت عقد البيع."
                            time="10:27 ص"
                            attachment={{
                                name: 'عقد-TS-10482.pdf',
                                size: '240 ك.ب',
                                href: '#',
                            }}
                        />
                    </div>
                </PreviewRow>
                <PreviewRow label="conversation row · 518:35962">
                    <div className="flex w-85 flex-col gap-1 rounded-xl bg-shell p-2">
                        <ConversationRow
                            href="#c1"
                            active
                            name="مصرف الجمهورية"
                            initials="م ج"
                            party="bank"
                            partyLabel="فريق المصرف"
                            context="TS-10482 · سالم الورفلي"
                            lastMessage="وصلنا كشف المرتب، نراجعه الآن."
                            time="10:24 ص"
                            unread={2}
                        />
                        <ConversationRow
                            href="#c2"
                            name="فريق تيسير"
                            initials="ت"
                            party="tayser"
                            partyLabel="دعم تيسير"
                            context="TK-2026-0412"
                            lastMessage="تم تحديث نسبة المحل حسب الاتفاقية."
                            time="أمس"
                        />
                        <ConversationRow
                            href="#c3"
                            name="ليبيا للتأمين"
                            initials="ل ت"
                            party="insurance"
                            partyLabel="التأمين"
                            context="TS-10477 · وثيقة التأمين"
                            lastMessage="أُصدرت الوثيقة، المرفق في الطلب."
                            time="الأحد"
                        />
                    </div>
                </PreviewRow>
            </div>
            {(['card', 'toast'] as const).map((look) => (
                <PreviewRow key={look} label={`notification card · ${look}`}>
                    {types.map((type) => (
                        <NotificationCard
                            key={type}
                            type={type}
                            look={look}
                            className="w-90"
                            title="عنوان التنبيه"
                            description="وصف مختصر"
                            time="الآن"
                            unread
                            onDismiss={
                                look === 'card' ? () => undefined : undefined
                            }
                        />
                    ))}
                </PreviewRow>
            ))}
            <PreviewRow label="notifications popover">
                <NotificationsPopover
                    title="الإشعارات"
                    summary="2 غير مقروءة"
                    days={[{ label: 'اليوم', items: [...feed] }]}
                    empty={{ title: 'لا إشعارات بعد', description: '' }}
                    trigger={
                        <Button variant="outline">
                            <Icon icon={Notification03Icon} />
                            {t('sample.open_notifications')}
                        </Button>
                    }
                />
            </PreviewRow>
        </PreviewSection>
    );
}
