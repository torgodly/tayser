import { useTranslation } from 'react-i18next';

import { Badge } from '@/components/ui/badge';

import { productNoun } from './replacement-summary';
import { statusTones } from './replacement-status';
import type { ReplacementDetails } from './types';

/**
 * The panel's heading (MW-5.1, gap 6): the status tag (h22, radius 8: «جديد · يتبقى يوم للرد», «قيد الفحص · قبل نهاية
 * الغد»), the Heading/LG title naming the customer by first name, and the defect in the customer's words with the
 * number of photos they attached.
 */
export function ReplacementPanelHeading({
    request,
    left,
}: {
    request: ReplacementDetails;
    left: string;
}) {
    const { t } = useTranslation('replacements');
    const female = request.customer.gender === 'female';
    const photos = request.photos.customer.length;

    return (
        <div className="flex flex-col items-start gap-1.5">
            <Badge
                tone={statusTones[request.status]}
                className="h-5.5 rounded-md ps-3 pe-2.5"
            >
                {t(`panel.tag.${request.status}`, { left })}
            </Badge>
            <p
                data-step-focus=""
                tabIndex={-1}
                className="text-2xl font-bold text-foreground outline-none"
            >
                {t(`panel.title.${request.status}`, {
                    name: request.customer.first_name,
                    product: productNoun(t, request),
                    context: female ? 'female' : undefined,
                })}
            </p>
            <p className="text-sm text-foreground-secondary">
                {t('panel.quote', { text: request.defect_description })}
                {photos > 0 &&
                    ` ${t(`panel.photos_${female ? 'female' : 'male'}`, { count: photos })}`}
            </p>
        </div>
    );
}
