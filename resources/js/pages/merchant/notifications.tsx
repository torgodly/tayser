import type { ReactNode } from 'react';

import {
    NotificationsScreen,
    type NotificationsScreenProps,
} from '@/features/notifications/notifications-screen';
import { MerchantLayout } from '@/layouts/merchant-layout';

export default function Notifications(props: NotificationsScreenProps) {
    return <NotificationsScreen {...props} />;
}

Notifications.layout = (page: ReactNode) => (
    <MerchantLayout>{page}</MerchantLayout>
);
