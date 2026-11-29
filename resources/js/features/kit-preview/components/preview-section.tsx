import type { ReactNode } from 'react';

type PreviewSectionProps = {
    id: string;
    title: string;
    figmaNode: string;
    children: ReactNode;
};

/** One kit component's preview block, anchored for screenshots and tagged with its Figma node id. */
export function PreviewSection({
    id,
    title,
    figmaNode,
    children,
}: PreviewSectionProps) {
    return (
        <section
            id={`kit-${id}`}
            data-figma-node={figmaNode}
            aria-labelledby={`kit-${id}-title`}
            className="flex flex-col gap-4 border-b border-border-subtle py-8"
        >
            <header className="flex items-baseline gap-3">
                <h2
                    id={`kit-${id}-title`}
                    className="text-xl font-bold text-foreground"
                >
                    {title}
                </h2>
                <code dir="ltr" className="text-xs text-muted-foreground">
                    {figmaNode}
                </code>
            </header>
            <div data-kit-canvas className="flex flex-col gap-6">
                {children}
            </div>
        </section>
    );
}

type PreviewRowProps = {
    label: string;
    children: ReactNode;
};

/** A labelled row of variants inside a preview section. */
export function PreviewRow({ label, children }: PreviewRowProps) {
    return (
        <div className="flex flex-col gap-2">
            <p dir="ltr" className="text-start text-2xs text-muted-foreground">
                {label}
            </p>
            <div className="flex flex-wrap items-center gap-4">{children}</div>
        </div>
    );
}
