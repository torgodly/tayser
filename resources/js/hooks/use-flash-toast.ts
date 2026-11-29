import { usePage } from '@inertiajs/react';
import { useEffect } from 'react';

import { toast } from '@/components/ui/sonner';

/**
 * Shows the success toast of a one-time status the server flashed after a redirect (a new code was sent, an
 * invitation was accepted, a document was uploaded). `messages` maps each status to its translated text.
 */
export function useFlashToast(messages: Partial<Record<string, string>>): void {
    const status = usePage().props.flash.status;
    const message = status === null ? undefined : messages[status];

    useEffect(() => {
        if (message !== undefined) {
            toast.success(message);
        }
    }, [message, status]);
}
