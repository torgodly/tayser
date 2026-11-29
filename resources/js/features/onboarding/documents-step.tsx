import { router, usePage } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

import { FormMessage } from '@/components/form-message';
import { DocumentRow } from '@/features/onboarding/document-row';
import { StepActions, StepScreen } from '@/features/onboarding/step-screen';
import { STEP_SLUGS } from '@/features/onboarding/step-slugs';
import type {
    ApplicationDocument,
    StepPageProps,
} from '@/features/onboarding/types';
import { UploadFailedNotice } from '@/features/onboarding/upload-failed-notice';
import { useDocumentUpload } from '@/features/onboarding/use-document-upload';
import merchant from '@/routes/merchant';

/** Where the register and passport photos came from (steps 1 and 3). */
const FROM_STEP: Record<string, number> = {
    commercial_register: 1,
    owner_passport: 3,
};

/**
 * MW-0.4 step 5 «المستندات» (4106:18882): one row per document; the register and passport arrive from steps 1 and 3,
 * the others are uploaded here. A dropped connection shows «تعذّر رفع المستند» (4128:40683) and loses nothing.
 */
export function DocumentsStep({ application }: StepPageProps) {
    const { t } = useTranslation('onboarding');
    const { errors } = usePage().props;
    const error = errors.onboarding ?? errors.file;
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
        if (!document.uploaded || document.format === null) {
            return t(
                document.required ? 'documents.required' : 'documents.optional',
            );
        }

        const format = t(`documents.${document.format}`);
        const step = FROM_STEP[document.type];

        return step === undefined
            ? t(
                  document.format === 'pdf'
                      ? 'documents.uploaded_pdf'
                      : 'documents.uploaded_image',
              )
            : t('documents.from_step', { format, step });
    }

    return (
        <StepScreen step={5}>
            <div className="flex w-full flex-col gap-2.5">
                {application.documents.map((document) => (
                    <DocumentRow
                        key={document.type}
                        label={document.label}
                        detail={detail(document)}
                        state={document.uploaded ? 'uploaded' : 'empty'}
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
                ))}
                {error !== undefined && <FormMessage>{error}</FormMessage>}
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
