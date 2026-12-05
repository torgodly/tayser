import type { ReactNode } from 'react';

import { Badge } from '@/components/ui/badge';

/**
 * The page's notice above the KPIs (MW-6.0 «تعذّر تحديث بيانات المصرف» 4176:81415, MW-6.3 «تحويل ديسمبر متأخر»
 * 4176:82405): a Tag (h22, radius 8, ps12 pe10, Body/XS/Medium) at the inline start, announced politely. With
 * `onSelect` it is a button that opens what it reports.
 */
export function NoticeTag({
    tone,
    children,
    onSelect,
}: {
    tone: 'warning' | 'danger' | 'info';
    children: ReactNode;
    onSelect?: () => void;
}) {
    const tag = (
        <Badge
            tone={tone}
            className="min-h-5.5 max-w-full rounded-md ps-3 pe-2.5 text-start whitespace-normal"
        >
            {children}
        </Badge>
    );

    return (
        <div role="status" className="flex">
            {onSelect === undefined ? (
                tag
            ) : (
                <button
                    type="button"
                    onClick={onSelect}
                    className="min-h-6 rounded-md outline-none hover:opacity-80 focus-visible:shadow-focus"
                >
                    {tag}
                </button>
            )}
        </div>
    );
}
