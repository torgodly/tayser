import { useRef, type ReactNode } from 'react';

import { Button } from '@/components/ui/button';

type FilePickButtonProps = {
    /** Called with the chosen photo or file. */
    onPick: (file: File) => void;
    loading?: boolean;
    variant?: 'link' | 'outline' | 'tinted' | 'destructive' | 'default';
    size?: 'sm' | 'default' | 'lg';
    className?: string;
    children: ReactNode;
};

/**
 * A kit Button that opens the camera or the file picker for a document (PDF, JPEG or PNG; checked again by the server).
 */
export function FilePickButton({
    onPick,
    loading = false,
    variant = 'link',
    size = 'sm',
    className,
    children,
}: FilePickButtonProps) {
    const input = useRef<HTMLInputElement>(null);

    return (
        <>
            <Button
                type="button"
                variant={variant}
                size={size}
                loading={loading}
                className={className}
                onClick={() => input.current?.click()}
            >
                {children}
            </Button>
            <input
                ref={input}
                type="file"
                accept="application/pdf,image/jpeg,image/png"
                capture="environment"
                className="sr-only"
                tabIndex={-1}
                aria-hidden="true"
                onChange={(event) => {
                    const file = event.target.files?.[0];
                    event.target.value = '';

                    if (file !== undefined) {
                        onPick(file);
                    }
                }}
            />
        </>
    );
}
