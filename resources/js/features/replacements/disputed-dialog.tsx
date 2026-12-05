import { BubbleChatIcon } from '@hugeicons/core-free-icons';
import { useId } from 'react';
import { useTranslation } from 'react-i18next';

import { Button } from '@/components/ui/button';
import merchant from '@/routes/merchant';

import { DialogError } from './dialog-error';
import { PHOTO_TYPES } from './photo-picker';
import { ReplacementNotice } from './replacement-notice';
import { SendFailedDialog } from './send-failed-dialog';
import type { ReplacementDetails } from './types';
import { useDecision } from './use-decision';

/**
 * «اعتراض الزبون» (MW-5.4): the customer disputed the rejection; Tayser's support reviews it within 2 business days.
 * «إرفاق صور الفحص» adds the inspection photos for support (up to 5); the ruling arrives here.
 */
export function DisputedDialog({
    request,
    onClose,
}: {
    request: ReplacementDetails;
    onClose: () => void;
}) {
    const { t } = useTranslation('replacements');
    const inputId = useId();
    const decision = useDecision(
        merchant.exchanges.evidence.store.url(request.public_id),
    );
    const attached = request.photos.inspection.length;

    return (
        <ReplacementNotice
            title={t('disputed.title')}
            icon={BubbleChatIcon}
            tone="info"
            heading={t('disputed.heading')}
            description={t('disputed.description')}
            entries={[
                {
                    id: 'order',
                    label: t('common.order'),
                    value: <bdi>{request.reference}</bdi>,
                },
                {
                    id: 'reason',
                    label: t('disputed.reason'),
                    value:
                        request.rejection_note ??
                        t(`reasons.${request.rejection_reason ?? 'other'}`),
                },
                ...(attached === 0
                    ? []
                    : [
                          {
                              id: 'photos',
                              label: t('reject.photos'),
                              value: t('disputed.attached', {
                                  count: attached,
                              }),
                          },
                      ]),
                {
                    id: 'status',
                    label: t('common.status'),
                    value: t('disputed.under_review'),
                    emphasis: true,
                },
            ]}
            onClose={onClose}
            actions={
                <>
                    <DialogError
                        message={
                            decision.error('photos') ??
                            decision.error('request')
                        }
                    />
                    <input
                        id={inputId}
                        type="file"
                        accept={PHOTO_TYPES.join(',')}
                        multiple
                        hidden
                        onChange={(event) => {
                            const photos = Array.from(
                                event.target.files ?? [],
                            ).slice(0, 5);
                            event.target.value = '';

                            if (photos.length > 0) {
                                decision.send({ photos });
                            }
                        }}
                    />
                    <Button
                        size="xl"
                        loading={decision.processing}
                        onClick={() =>
                            document.getElementById(inputId)?.click()
                        }
                    >
                        {t('disputed.attach')}
                    </Button>
                    <Button size="xl" variant="ghost" onClick={onClose}>
                        {t('common.back_to_list')}
                    </Button>
                    <SendFailedDialog decision={decision} onBack={onClose} />
                </>
            }
        />
    );
}
