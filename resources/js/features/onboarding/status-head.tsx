import type { ReactNode } from 'react';

import { Badge } from '@/components/ui/badge';

/**
 * The status screens' head (MW-0.6 «Head» 4107:17166): the Tag · Styled state, the title (Heading/LG) and an optional
 * line (Body/MD/Regular, Text/Secondary); the head's own gap is 8 on «قيد المراجعة» and 12 when details follow.
 */
export function StatusHead({
    tag,
    tone,
    title,
    description,
}: {
    tag: string;
    tone: 'success' | 'warning' | 'danger';
    title: string;
    description?: ReactNode;
}) {
    return (
        <div className="flex w-full flex-col items-start gap-2">
            <Badge tone={tone}>{tag}</Badge>
            <h1 className="text-2xl font-bold text-foreground">{title}</h1>
            {description !== undefined && (
                <p className="text-sm text-foreground-secondary">
                    {description}
                </p>
            )}
        </div>
    );
}
