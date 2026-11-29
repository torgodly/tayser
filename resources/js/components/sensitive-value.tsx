import { ViewIcon, ViewOffIcon } from '@hugeicons/core-free-icons';
import { useEffect, useRef, useState } from 'react';
import { useTranslation } from 'react-i18next';

import { ConfirmDialog } from '@/components/confirm-dialog';
import { Button } from '@/components/ui/button';
import { Icon } from '@/components/ui/icon';
import { formatNumber } from '@/lib/format';

/** A reveal lasts five minutes (bank-web B-1.0 roles drawer, admin A-2.1: "5 دقائق فقط"). */
export const REVEAL_SECONDS = 5 * 60;

type SensitiveValueProps = {
    /** What is hidden ("الرقم الوطني", "المرتب"), used in the dialog and labels. */
    label: string;
    /** The masked value as the server sends it ("1199 •••• 4410"). */
    masked: string;
    /** Asks the server to reveal with the logged reason; resolves to the full value. */
    onReveal: (reason: string) => Promise<string>;
    minReasonLength?: number;
};

function Countdown({ seconds, onEnd }: { seconds: number; onEnd: () => void }) {
    const { t, i18n } = useTranslation('ui');
    // Measured against a deadline, so a throttled background tab still hides the value on time.
    const [deadline] = useState(() => Date.now() + seconds * 1000);
    const [now, setNow] = useState(() => Date.now());
    const left = Math.max(0, Math.ceil((deadline - now) / 1000));
    const clock = `${formatNumber(Math.floor(left / 60), i18n.language)}:${formatNumber(left % 60, i18n.language, { minimumIntegerDigits: 2 })}`;

    useEffect(() => {
        const timer = window.setInterval(() => setNow(Date.now()), 1000);

        return () => window.clearInterval(timer);
    }, []);

    useEffect(() => {
        if (left === 0) {
            onEnd();
        }
    }, [left, onEnd]);

    return (
        <span
            className="text-xs text-warning-subtle-foreground tabular-nums"
            role="timer"
            aria-live="off"
        >
            {t('sensitive.hides_in', { time: clock })}
        </span>
    );
}

/**
 * A masked personal value (national ID, salary) with «إظهار»: the reveal asks for a reason (logged, ADR 0003), shows the
 * value for five minutes with a countdown, then masks it again; «إخفاء» masks it early. Reveal and re-mask are announced
 * in a polite status region and focus moves to the button that remains («إخفاء» after a reveal, «إظهار» after a
 * re-mask). A failed reveal keeps the dialog open with an error. Value and mask sit in one LTR isolate, so «•,••• د.ل»
 * keeps the revealed amount's order in RTL.
 */
export function SensitiveValue({
    label,
    masked,
    onReveal,
    minReasonLength = 10,
}: SensitiveValueProps) {
    const { t } = useTranslation('ui');
    const [value, setValue] = useState<string | null>(null);
    const [asking, setAsking] = useState(false);
    const [loading, setLoading] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const [announcement, setAnnouncement] = useState('');
    const rootRef = useRef<HTMLSpanElement>(null);
    const revealRef = useRef<HTMLButtonElement>(null);
    const hideRef = useRef<HTMLButtonElement>(null);
    const focusRevealRef = useRef(false);

    useEffect(() => {
        if (value === null && focusRevealRef.current) {
            focusRevealRef.current = false;
            revealRef.current?.focus();
        }
    }, [value]);

    const reveal = async (reason: string | null) => {
        setLoading(true);
        setError(null);

        try {
            setValue(await onReveal(reason ?? ''));
            setAsking(false);
            setAnnouncement(t('sensitive.revealed', { label }));
        } catch {
            setError(t('sensitive.error'));
        } finally {
            setLoading(false);
        }
    };

    const mask = () => {
        const active = document.activeElement;
        // Return focus only when it would otherwise be lost; never pull it from elsewhere on the page.
        focusRevealRef.current =
            active === null ||
            active === document.body ||
            rootRef.current?.contains(active) === true;
        setValue(null);
        setAnnouncement(t('sensitive.masked', { label }));
    };

    return (
        <span
            ref={rootRef}
            data-slot="sensitive-value"
            className="inline-flex flex-wrap items-center gap-2"
        >
            <bdi
                dir="ltr"
                className="text-sm font-medium text-foreground tabular-nums"
                aria-hidden={value === null ? true : undefined}
            >
                {value ?? masked}
            </bdi>
            {value === null ? (
                <>
                    <span className="sr-only">
                        {t('sensitive.hidden', { label })}
                    </span>
                    <Button
                        ref={revealRef}
                        variant="link"
                        size="sm"
                        className="h-auto"
                        onClick={() => setAsking(true)}
                    >
                        <Icon icon={ViewIcon} size="sm" />
                        {t('sensitive.reveal')}
                    </Button>
                </>
            ) : (
                <>
                    <Countdown seconds={REVEAL_SECONDS} onEnd={mask} />
                    <Button
                        ref={hideRef}
                        variant="link"
                        size="sm"
                        className="h-auto"
                        onClick={mask}
                    >
                        <Icon icon={ViewOffIcon} size="sm" />
                        {t('sensitive.hide')}
                    </Button>
                </>
            )}
            <span role="status" className="sr-only">
                {announcement}
            </span>
            <ConfirmDialog
                open={asking}
                onOpenChange={(open) => {
                    setAsking(open);
                    setError(null);
                }}
                title={t('sensitive.title', { label })}
                description={t('sensitive.description')}
                confirmLabel={t('sensitive.confirm')}
                cancelLabel={t('sensitive.cancel')}
                processing={loading}
                error={error}
                finalFocus={() => hideRef.current ?? revealRef.current}
                reason={{
                    label: t('sensitive.reason'),
                    minLength: minReasonLength,
                    error: t('sensitive.reason_error', {
                        count: minReasonLength,
                    }),
                }}
                onConfirm={(reason) => void reveal(reason)}
            />
        </span>
    );
}
