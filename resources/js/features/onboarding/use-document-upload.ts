import { router } from '@inertiajs/react';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';

import { formatNumber } from '@/lib/format';
import type { RouteDefinition } from '@/wayfinder';

/** What the server accepts (MerchantApplication::DOCUMENT_MIME_TYPES, DOCUMENT_MAX_KILOBYTES). */
const ACCEPTED_TYPES = ['application/pdf', 'image/jpeg', 'image/png'];
const MAX_MEGABYTES = 10;

type Failure = { key: string; route: RouteDefinition<'post'>; file: File };

/**
 * Sends one photo or file to an application document route (scan or upload). A file of another type or above 10 MB is
 * refused in the browser before anything is sent; a refusal (here or from the server) is kept as `error` for the row
 * that was uploading, so it shows inside that row (4106:18882). `progress` is the sent percentage. A dropped connection
 * leaves the step as it was and reports `failed`, so the applicant can retry (MW-0.4 «تعذّر رفع المستند», 4128:40683).
 */
export function useDocumentUpload() {
    const { t, i18n } = useTranslation('onboarding');
    const [uploading, setUploading] = useState<string | null>(null);
    const [progress, setProgress] = useState<number | null>(null);
    const [error, setError] = useState<{ key: string; message: string } | null>(
        null,
    );
    const [failed, setFailed] = useState<Failure | null>(null);

    function refusal(file: File): string | null {
        if (!ACCEPTED_TYPES.includes(file.type)) {
            return t('documents.wrong_type');
        }

        return file.size > MAX_MEGABYTES * 1024 * 1024
            ? t('documents.too_large', {
                  size: formatNumber(MAX_MEGABYTES, i18n.language),
              })
            : null;
    }

    function upload(key: string, route: RouteDefinition<'post'>, file: File) {
        setFailed(null);
        const refused = refusal(file);
        setError(refused === null ? null : { key, message: refused });

        if (refused !== null) {
            return;
        }

        setUploading(key);
        setProgress(0);
        router.post(
            route.url,
            { file },
            {
                forceFormData: true,
                preserveScroll: true,
                onProgress: (event) => setProgress(event?.percentage ?? null),
                onError: (errors) => {
                    const message =
                        errors.file ??
                        errors.onboarding ??
                        Object.values(errors)[0];

                    if (message !== undefined) {
                        setError({ key, message });
                    }
                },
                onNetworkError: () => {
                    setFailed({ key, route, file });

                    return false;
                },
                onFinish: () => {
                    setUploading(null);
                    setProgress(null);
                },
            },
        );
    }

    return {
        uploading,
        progress,
        /** The refusal of the row with this key, if its last upload was refused. */
        errorFor: (key: string) => (error?.key === key ? error.message : null),
        failed: failed?.key ?? null,
        upload,
        retry: () =>
            failed !== null && upload(failed.key, failed.route, failed.file),
        dismiss: () => setFailed(null),
    };
}
