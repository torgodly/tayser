import type { ReactNode } from 'react';

/**
 * A public screen's heading: the title (Heading/LG, Text/Primary) and an optional line under it (Body/MD/Regular,
 * Text/Secondary, at most 420 wide as drawn even in the 480 column), each a child of the column's 16 px stack.
 */
export function AuthHeading({
    title,
    description,
}: {
    title: string;
    description?: ReactNode;
}) {
    return (
        <>
            <h1 className="text-2xl font-bold text-foreground">{title}</h1>
            {description !== undefined && (
                <p className="w-full max-w-105 text-sm text-foreground-secondary">
                    {description}
                </p>
            )}
        </>
    );
}
