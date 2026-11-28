import type { ReactNode } from 'react';

type AuthCardProps = {
    eyebrow?: string;
    title: string;
    description?: string;
    children: ReactNode;
};

/** The centered card of every sign-in step; restyled from Figma in phase 2. */
export function AuthCard({
    eyebrow,
    title,
    description,
    children,
}: AuthCardProps) {
    return (
        <main className="flex min-h-screen items-center justify-center bg-background p-4 text-foreground">
            <section
                aria-labelledby="auth-card-title"
                className="flex w-full max-w-md flex-col gap-6 rounded-xl border bg-card p-6 text-card-foreground shadow-sm"
            >
                <header className="flex flex-col gap-1 text-start">
                    {eyebrow !== undefined && (
                        <p className="text-sm text-muted-foreground">
                            {eyebrow}
                        </p>
                    )}
                    <h1 id="auth-card-title" className="text-xl font-bold">
                        {title}
                    </h1>
                    {description !== undefined && (
                        <p className="text-sm text-muted-foreground">
                            {description}
                        </p>
                    )}
                </header>
                {children}
            </section>
        </main>
    );
}
