import type { ReactNode } from 'react';

import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';

type SubmitButtonProps = {
    processing: boolean;
    children: ReactNode;
};

/** The form's primary action; shows progress and blocks double submits while processing. */
export function SubmitButton({ processing, children }: SubmitButtonProps) {
    return (
        <Button
            type="submit"
            size="lg"
            className="w-full"
            disabled={processing}
            aria-busy={processing}
        >
            {processing && <Spinner aria-hidden="true" />}
            {children}
        </Button>
    );
}
