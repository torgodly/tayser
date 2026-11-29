import { router } from '@inertiajs/react';
import { useState } from 'react';

import type { RouteDefinition } from '@/wayfinder';

/**
 * Sends one photo or file to an application document route (scan or upload). A dropped connection leaves the step
 * as it was and reports `failed`, so the applicant can retry (MW-0.4 «تعذّر رفع المستند»).
 */
export function useDocumentUpload() {
    const [uploading, setUploading] = useState<string | null>(null);
    const [failed, setFailed] = useState<{
        key: string;
        route: RouteDefinition<'post'>;
        file: File;
    } | null>(null);

    function upload(key: string, route: RouteDefinition<'post'>, file: File) {
        setFailed(null);
        setUploading(key);
        router.post(
            route.url,
            { file },
            {
                forceFormData: true,
                preserveScroll: true,
                onNetworkError: () => {
                    setFailed({ key, route, file });

                    return false;
                },
                onFinish: () => setUploading(null),
            },
        );
    }

    return {
        uploading,
        failed: failed?.key ?? null,
        upload,
        retry: () =>
            failed !== null && upload(failed.key, failed.route, failed.file),
        dismiss: () => setFailed(null),
    };
}
