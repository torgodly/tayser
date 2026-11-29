import { ResumeScreen } from '@/features/onboarding/resume-screen';
import type { Application } from '@/features/onboarding/types';

export default function ResumeApplication({
    application,
}: {
    application: Application;
}) {
    return <ResumeScreen application={application} />;
}
