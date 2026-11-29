/** The parts of the browser's BarcodeDetector the scan uses (not yet in TypeScript's DOM types). */
type Detector = {
    detect: (source: HTMLVideoElement) => Promise<{ rawValue: string }[]>;
};
type DetectorConstructor = new (options: { formats: string[] }) => Detector;

const FORMATS = ['qr_code', 'code_128', 'code_39', 'ean_13', 'itf'];
const EVERY_MS = 300;

/** The browser's BarcodeDetector, when it has one. */
export function barcodeDetector(): DetectorConstructor | null {
    if (typeof window === 'undefined') {
        return null;
    }

    return (
        (window as unknown as { BarcodeDetector?: DetectorConstructor })
            .BarcodeDetector ?? null
    );
}

/**
 * Starts the back camera in the video and reads codes until one of `length` digits shows up (then `onCode` once), or
 * reports `onUnavailable` when there is no detector, no camera or no permission. Returns the cleanup that stops the
 * camera.
 */
export function scanCodes(
    video: HTMLVideoElement,
    length: number,
    handlers: { onCode: (code: string) => void; onUnavailable: () => void },
): () => void {
    const Detector = barcodeDetector();
    let stream: MediaStream | null = null;
    let timer: number | undefined;
    let stopped = false;
    const stop = () => {
        stopped = true;
        window.clearInterval(timer);
        stream?.getTracks().forEach((track) => track.stop());
    };

    if (
        Detector === null ||
        navigator.mediaDevices?.getUserMedia === undefined
    ) {
        handlers.onUnavailable();

        return stop;
    }

    const detector = new Detector({ formats: FORMATS });
    const pattern = new RegExp(`^\\d{${length}}$`);

    navigator.mediaDevices
        .getUserMedia({ video: { facingMode: 'environment' }, audio: false })
        .then(async (media) => {
            stream = media;

            if (stopped) {
                stop();

                return;
            }

            video.srcObject = media;
            await video.play();
            timer = window.setInterval(() => {
                detector
                    .detect(video)
                    .then((codes) => {
                        const code = codes
                            .map((each) => each.rawValue.trim())
                            .find((value) => pattern.test(value));

                        if (code !== undefined && !stopped) {
                            stop();
                            handlers.onCode(code);
                        }
                    })
                    .catch(() => undefined);
            }, EVERY_MS);
        })
        .catch(() => {
            if (!stopped) {
                stop();
                handlers.onUnavailable();
            }
        });

    return stop;
}
