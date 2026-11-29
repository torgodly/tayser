import { StatusScreen } from '@/features/onboarding/status-screen';
import type { Application } from '@/features/onboarding/types';

export default function ApplicationStatus({
    application,
}: {
    application: Application;
}) {
    return <StatusScreen application={application} />;
}
