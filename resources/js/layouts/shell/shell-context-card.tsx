import type { ReactNode } from 'react';

import type { ShellExtras } from './shell-context';

const contextCardClasses =
    'flex w-full items-center gap-2 rounded-lg border border-shell-card-border bg-shell-card py-2 ps-2 pe-2.5 text-start';

/** The context card: a button opening the portal's switcher when it has one (the owner's branches), else a plain card. */
export function ShellContextCard({
    switcher,
    children,
}: {
    switcher: NonNullable<ShellExtras['contextSwitch']> | null;
    children: ReactNode;
}) {
    return switcher === null ? (
        <div className={contextCardClasses}>{children}</div>
    ) : (
        <button
            type="button"
            onClick={switcher.onOpen}
            aria-haspopup="dialog"
            aria-label={switcher.label}
            className={`${contextCardClasses} outline-none hover:bg-nav-hover focus-visible:shadow-focus`}
        >
            {children}
        </button>
    );
}
