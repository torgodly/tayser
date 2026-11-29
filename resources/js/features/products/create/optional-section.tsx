import { ArrowDown01Icon, ArrowRight01Icon } from '@hugeicons/core-free-icons';
import { useId, useState, type ReactNode } from 'react';

import { Icon } from '@/components/ui/icon';

/**
 * A collapsed optional part of the new-product form (MW-2.2 4103:42271): a Body/MD/Medium brand line with a chevron
 * («الخيارات (اللون، السعة) · اختياري»); pressing it shows the fields under it.
 */
export function OptionalSection({
    label,
    children,
}: {
    label: string;
    children: ReactNode;
}) {
    const id = useId();
    const [open, setOpen] = useState(false);

    return (
        <div className="flex flex-col gap-3">
            <button
                type="button"
                aria-expanded={open}
                aria-controls={id}
                onClick={() => setOpen(!open)}
                className="flex items-center gap-1.5 self-start rounded-xs text-sm font-medium text-brand-subtle-foreground outline-none focus-visible:shadow-focus"
            >
                <Icon
                    icon={open ? ArrowDown01Icon : ArrowRight01Icon}
                    size="sm"
                />
                {label}
            </button>
            {open && (
                <div id={id} className="flex flex-col gap-4">
                    {children}
                </div>
            )}
        </div>
    );
}
