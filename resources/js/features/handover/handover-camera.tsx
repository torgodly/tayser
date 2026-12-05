import { useEffect, useEffectEvent, useRef } from 'react';
import { useTranslation } from 'react-i18next';

import { ResultDialogActions } from '@/components/result-dialog';
import { Button } from '@/components/ui/button';

import { scanCodes } from './scan-codes';

type HandoverCameraProps = {
    length: number;
    onCode: (code: string) => void;
    onUnavailable: () => void;
    onManual: () => void;
};

/**
 * Scanning the customer's pickup code with the camera (MW-1.4): the back camera's picture in a rounded frame while the
 * browser's BarcodeDetector looks for a code of the right length (QR or barcode); found, it is checked at once.
 * Without BarcodeDetector or camera access (refused, no camera) the window shows «الكاميرا غير متاحة».
 */
export function HandoverCamera({
    length,
    onCode,
    onUnavailable,
    onManual,
}: HandoverCameraProps) {
    const { t } = useTranslation('handover');
    const videoRef = useRef<HTMLVideoElement>(null);
    const found = useEffectEvent((code: string) => onCode(code));
    const unavailable = useEffectEvent(() => onUnavailable());

    useEffect(() => {
        const video = videoRef.current;

        if (video === null) {
            return;
        }

        return scanCodes(video, length, {
            onCode: (code) => found(code),
            onUnavailable: () => unavailable(),
        });
    }, [length]);

    return (
        <div className="flex flex-col gap-4">
            <p
                className="text-sm text-foreground-secondary"
                data-step-focus=""
                tabIndex={-1}
            >
                {t('camera.scanning')}
            </p>
            <video
                ref={videoRef}
                muted
                playsInline
                aria-label={t('camera.preview')}
                className="aspect-square w-full rounded-2xl bg-foreground object-cover"
            />
            <ResultDialogActions>
                <Button size="xl" variant="ghost" onClick={onManual}>
                    {t('camera.manual')}
                </Button>
            </ResultDialogActions>
        </div>
    );
}
