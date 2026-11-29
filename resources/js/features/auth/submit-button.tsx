import type { ReactNode } from 'react';

import { Button } from '@/components/ui/button';

type SubmitButtonProps = {
    processing: boolean;
    children: ReactNode;
};

/** The form's primary action; shows progress and blocks double submits while processing. */
export function SubmitButton({ processing, children }: SubmitButtonProps) {
    return (
        <Button type="submit" size="lg" className="w-full" loading={processing}>
            {children}
        </Button>
    );
}
