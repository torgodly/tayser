import type { ReactNode } from 'react';

import { cn } from '@/lib/utils';

export type InfoRow = {
    label: string;
    value: ReactNode;
    /** Success: the value in Text/Success (a next step, a running check). */
    tone?: 'default' | 'success';
};

/**
 * The «Details» card of the public screens (MW-0.3 invitation, MW-0.4 «استكمال الطلب», MW-0.6 «المتجر مفعّل»):
 * Component/Mobile/Card-Bg, radius 20, p16, gap 12; each row the label (Body/MD/Regular Text/Secondary) at the
 * start and the value (Body/MD/Medium Text/Primary) at the end. An optional heading (Body/LG/Bold) leads the card.
 */
export function InfoRows({
    rows,
    heading,
    className,
}: {
    rows: InfoRow[];
    heading?: string;
    className?: string;
}) {
    return (
        <div
            className={cn(
                'flex w-full flex-col gap-3 rounded-2xl bg-subtle p-4',
                className,
            )}
        >
            {heading !== undefined && (
                <p className="text-base font-bold text-foreground">{heading}</p>
            )}
            <dl className="flex flex-col gap-3 text-sm">
                {rows.map((row) => (
                    <div
                        key={row.label}
                        className="flex items-center justify-between gap-4"
                    >
                        <dt className="text-foreground-secondary">
                            {row.label}
                        </dt>
                        <dd
                            className={cn(
                                'text-end font-medium',
                                row.tone === 'success'
                                    ? 'text-success-subtle-foreground'
                                    : 'text-foreground',
                            )}
                        >
                            {row.value}
                        </dd>
                    </div>
                ))}
            </dl>
        </div>
    );
}
