import { Clock01Icon } from '@hugeicons/core-free-icons';
import { useEffect, useState } from 'react';
import { useTranslation } from 'react-i18next';

import {
    AlertDialog,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogTitle,
} from '@/components/ui/alert-dialog';
import { Button } from '@/components/ui/button';
import {
    DialogFooter,
    DialogHeader,
    DialogMedia,
    DialogText,
} from '@/components/ui/dialog';
import { Icon } from '@/components/ui/icon';
import { formatNumber } from '@/lib/format';

type IdleWarningDialogProps = {
    /** When the session ends (epoch ms); the dialog is open while set. */
    endsAt: number | null;
    onStayActive: () => void;
    onSignOut: () => void;
};

/** «1:59» left until `endsAt`, ticking each second. */
function useClock(endsAt: number): string {
    const { i18n } = useTranslation();
    const [now, setNow] = useState(() => Date.now());
    const left = Math.max(0, Math.ceil((endsAt - now) / 1000));

    useEffect(() => {
        const timer = window.setInterval(() => setNow(Date.now()), 1000);

        return () => window.clearInterval(timer);
    }, []);

    return `${formatNumber(Math.floor(left / 60), i18n.language)}:${formatNumber(left % 60, i18n.language, { minimumIntegerDigits: 2 })}`;
}

function Countdown({ endsAt }: { endsAt: number }) {
    const { t } = useTranslation('shell');
    const clock = useClock(endsAt);

    // The dialog's opening is announced (alertdialog title + description); the ticking clock is not.
    return (
        <span role="timer" aria-live="off" className="tabular-nums">
            {t('idle.ends_in', { time: clock })}
        </span>
    );
}

/**
 * The idle warning (MW-0.1 «انتهت الجلسة» 4128:40081, opened two minutes ahead, WCAG 2.2.1): an alert dialog
 * announced when it opens, with the countdown and «متابعة الجلسة» (focused, sends the keep-alive) or «تسجيل الخروج».
 * Unsaved form input is kept as a draft either way.
 */
export function IdleWarningDialog({
    endsAt,
    onStayActive,
    onSignOut,
}: IdleWarningDialogProps) {
    const { t } = useTranslation('shell');

    return (
        <AlertDialog
            open={endsAt !== null}
            onOpenChange={(open) => {
                if (!open) {
                    onStayActive();
                }
            }}
        >
            <AlertDialogContent>
                <DialogHeader>
                    <DialogMedia tone="brand">
                        <Icon icon={Clock01Icon} />
                    </DialogMedia>
                    <DialogText>
                        <AlertDialogTitle>
                            {endsAt === null ? null : (
                                <Countdown endsAt={endsAt} />
                            )}
                        </AlertDialogTitle>
                        <AlertDialogDescription>
                            {t('idle.description')}
                        </AlertDialogDescription>
                    </DialogText>
                </DialogHeader>
                <DialogFooter>
                    <AlertDialogCancel variant="default">
                        {t('idle.stay')}
                    </AlertDialogCancel>
                    <Button variant="secondary" onClick={onSignOut}>
                        {t('idle.sign_out')}
                    </Button>
                </DialogFooter>
            </AlertDialogContent>
        </AlertDialog>
    );
}
