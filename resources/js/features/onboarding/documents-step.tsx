import { router } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

import { DocumentRow } from '@/features/onboarding/document-row';
import { StepActions, StepScreen } from '@/features/onboarding/step-screen';
import { STEP_SLUGS } from '@/features/onboarding/step-slugs';
import type {
    ApplicationDocument,
    StepPageProps,
} from '@/features/onboarding/types';
import { UploadFailedNotice } from '@/features/onboarding/upload-failed-notice';
import { useDocumentUpload } from '@/features/onboarding/use-document-upload';
import { formatPercent } from '@/lib/format';
import merchant from '@/routes/merchant';

/**
 * MW-0.4 step 5 «المستندات» (4106:18882): the four drawn documents (register, trade licence, tax certificate,
 * passport); a photo taken in step 1 or 3 says so («مرفوع من الخطوة 1»), the others are uploaded here with their
 * progress. A refused file (type, size, unreadable) shows its reason inside its row with «إعادة التصوير». A dropped connection shows «تعذّر رفع المستند» (4128:40683) and loses nothing.
 */
export function DocumentsStep({ application }: StepPageProps) {
    const { t, i18n } = useTranslation('onboarding');
    const upload = useDocumentUpload();
    const failed = application.documents.find(
        (document) => document.type === upload.failed,
    );

    if (failed !== undefined) {
        return (
            <UploadFailedNotice
                document={failed.label}
                onRetry={upload.retry}
                onLater={upload.dismiss}
            />
        );
    }

    function detail(document: ApplicationDocument): string {
        if (upload.uploading === document.type && upload.progress !== null) {
            return t('documents.uploading', {
                percent: formatPercent(upload.progress, i18n.language),
            });
        }

        if (!document.uploaded || document.format === null) {
            return t(
                document.required ? 'documents.required' : 'documents.optional',
            );
        }

        const format = t(`documents.${document.format}`);

        return document.from_step === null
            ? t('documents.uploaded', { format })
            : t('documents.from_step', { format, step: document.from_step });
    }

    return (
        <StepScreen step={5}>
            <div className="flex w-full flex-col gap-2.5">
                {application.documents.map((document) => {
                    const error = upload.errorFor(document.type);

                    return (
                        <DocumentRow
                            key={document.type}
                            label={document.label}
                            detail={error ?? detail(document)}
                            state={
                                error !== null
                                    ? 'error'
                                    : document.uploaded
                                      ? 'uploaded'
                                      : 'empty'
                            }
                            uploading={upload.uploading === document.type}
                            onPick={(file) =>
                                upload.upload(
                                    document.type,
                                    merchant.application.documents.upload(
                                        document.type,
                                    ),
                                    file,
                                )
                            }
                        />
                    );
                })}
            </div>
            <form
                className="w-full"
                onSubmit={(event) => {
                    event.preventDefault();
                    router.visit(merchant.application.step(STEP_SLUGS[5]));
                }}
            >
                <StepActions
                    step={5}
                    processing={false}
                    disabled={application.documents.some(
                        (document) => document.required && !document.uploaded,
                    )}
                />
            </form>
        </StepScreen>
    );
}
