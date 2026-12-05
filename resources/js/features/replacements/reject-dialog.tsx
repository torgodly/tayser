import { useId, useState } from 'react';
import { useTranslation } from 'react-i18next';

import { ResultDialog } from '@/components/result-dialog';
import { SummaryList } from '@/components/summary-list';
import { Button } from '@/components/ui/button';
import { Field, FieldError, FieldLabel } from '@/components/ui/field';
import { Textarea } from '@/components/ui/textarea';
import merchant from '@/routes/merchant';

import { DialogError } from './dialog-error';
import { PhotoPicker } from './photo-picker';
import { SendFailedDialog } from './send-failed-dialog';
import type { RejectionReason, ReplacementDetails } from './types';
import { useDecision } from './use-decision';

/**
 * «رفض استبدال خالد؟» (MW-5.2 «تأكيد الرفض»): the customer is told the reason (with the inspection photos once the
 * product was inspected) and may dispute it within 48 hours. The request, the reason and the photos as divided rows,
 * the photos to attach after an inspection, the note for «سبب آخر», then «رفض الاستبدال» (Danger) over «تراجع».
 */
export function RejectDialog({
    request,
    reason,
    onBack,
    onClose,
}: {
    request: ReplacementDetails;
    reason: RejectionReason;
    onBack: () => void;
    onClose: () => void;
}) {
    const { t } = useTranslation('replacements');
    const noteId = useId();
    const [photos, setPhotos] = useState<File[]>([]);
    const [note, setNote] = useState('');
    const decision = useDecision(
        merchant.exchanges.rejection.store.url(request.public_id),
    );
    const inspected = request.status === 'inspecting';

    return (
        <ResultDialog
            title={t('reject.title', { name: request.customer.first_name })}
            open
            focusStep
            alert
            onOpenChange={(open) => !open && onClose()}
        >
            <p className="text-sm text-foreground-secondary">
                {t(
                    inspected
                        ? 'reject.description'
                        : 'reject.description_early',
                )}
            </p>
            <SummaryList
                cells
                entries={[
                    {
                        id: 'order',
                        label: t('common.order'),
                        value: <bdi>{request.reference}</bdi>,
                    },
                    {
                        id: 'reason',
                        label: t('reject.reason'),
                        value: t(`reasons.${reason}`),
                    },
                    ...(inspected
                        ? [
                              {
                                  id: 'photos',
                                  label: t('reject.photos'),
                                  value: t('reject.photos_count', {
                                      count: photos.length,
                                  }),
                              },
                          ]
                        : []),
                ]}
            />
            {inspected && (
                <PhotoPicker
                    photos={photos}
                    error={decision.error('photos')}
                    onChange={setPhotos}
                />
            )}
            {reason === 'other' && (
                <Field invalid={decision.error('note') !== undefined} required>
                    <FieldLabel htmlFor={noteId}>{t('reject.note')}</FieldLabel>
                    <Textarea
                        id={noteId}
                        required
                        minLength={5}
                        maxLength={500}
                        value={note}
                        placeholder={t('reject.note_placeholder')}
                        onChange={(event) => setNote(event.target.value)}
                    />
                    <FieldError>{decision.error('note')}</FieldError>
                </Field>
            )}
            <div className="flex flex-col gap-2.5 pt-3">
                <DialogError
                    message={
                        decision.error('reason') ?? decision.error('request')
                    }
                />
                <Button
                    size="xl"
                    variant="destructive"
                    loading={decision.processing}
                    onClick={() => decision.send({ reason, note, photos })}
                >
                    {t('reject.confirm')}
                </Button>
                <Button size="xl" variant="ghost" onClick={onBack}>
                    {t('common.back')}
                </Button>
            </div>
            <SendFailedDialog decision={decision} onBack={onClose} />
        </ResultDialog>
    );
}
