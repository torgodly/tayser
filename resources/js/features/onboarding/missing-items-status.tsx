import { Form } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { DocumentRow } from '@/features/onboarding/document-row';
import { StatusHead } from '@/features/onboarding/status-head';
import type { Application } from '@/features/onboarding/types';
import { UploadFailedNotice } from '@/features/onboarding/upload-failed-notice';
import { useDocumentUpload } from '@/features/onboarding/use-document-upload';
import merchant from '@/routes/merchant';

/**
 * MW-0.6 «حالة الطلب · نواقص» (4107:17205): exactly what is missing and why (Alert Warning), each item's Document Row
 * to upload it again, and one button, «أرسل النواقص», that confirms with a code and resubmits (GS1-04).
 */
export function MissingItemsStatus({
    application,
}: {
    application: Application;
}) {
    const { t } = useTranslation('onboarding');
    const upload = useDocumentUpload();
    const items = application.missing_items;
    const outstanding = items.filter((item) => !item.provided);
    const first = outstanding[0] ?? items[0];
    const failed = items.find((item) => item.document === upload.failed);
    const count = outstanding.length;
    const title =
        count === 1
            ? t('status.missing_title_one')
            : count === 2
              ? t('status.missing_title_two')
              : t('status.missing_title_other', { count });

    if (failed !== undefined) {
        return (
            <UploadFailedNotice
                document={failed.label}
                onRetry={upload.retry}
                onLater={upload.dismiss}
            />
        );
    }

    return (
        <>
            <StatusHead
                tone="danger"
                tag={t('status.missing_tag')}
                title={title}
            />
            {first !== undefined && (
                <Alert tone="warning">
                    <AlertTitle>
                        {t('status.missing_alert_title', {
                            document: first.label,
                        })}
                    </AlertTitle>
                    <AlertDescription>
                        {first.note ?? t('status.missing_note_default')}
                    </AlertDescription>
                </Alert>
            )}
            {items.map((item) => (
                <DocumentRow
                    key={item.document}
                    label={item.label}
                    detail={
                        item.provided
                            ? t('status.provided')
                            : t('status.rejected_item', {
                                  note:
                                      item.note ??
                                      t('status.missing_note_default'),
                              })
                    }
                    state={item.provided ? 'uploaded' : 'error'}
                    uploading={upload.uploading === item.document}
                    onPick={(file) =>
                        upload.upload(
                            item.document,
                            merchant.application.documents.upload(
                                item.document,
                            ),
                            file,
                        )
                    }
                />
            ))}
            <Form {...merchant.application.sendCode.form()} className="w-full">
                {({ processing }) => (
                    <Button
                        type="submit"
                        size="lg"
                        className="w-full"
                        loading={processing}
                        disabled={count > 0}
                    >
                        {t('status.send_missing')}
                    </Button>
                )}
            </Form>
        </>
    );
}
