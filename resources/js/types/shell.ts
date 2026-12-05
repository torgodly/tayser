/** One page in the sidebar tree, already filtered by the user's permissions on the server. */
export type ShellNavItem = {
    key: string;
    href: string;
    current: boolean;
};

/** A rail section; `bottom` groups (help, settings) sit under the rail's spacer. */
export type ShellNavGroup = {
    key: string;
    bottom: boolean;
    items: ShellNavItem[];
};

/** A sidebar shortcut («اختصارات») with its tone dot. */
export type ShellShortcut = {
    key: string;
    tone: 'warning' | 'danger' | 'info';
    href: string;
};

export type ShellNavigation = {
    groups: ShellNavGroup[];
    current: { group: string | null; item: string | null };
    shortcuts: ShellShortcut[];
};

/** The portal shell's shared props (HandleInertiaRequests `shell`); null outside a signed-in portal page. */
export type Shell = {
    navigation: ShellNavigation;
    /** `team`: the card's second line when there is no branch (a Tayser role key, or `all_branches` for bank staff). */
    context: {
        organization: string;
        branch: string | null;
        team: string | null;
    };
    /** The bell's feed (JSON) and the notifications page, once the portal has them (MW-1.3). */
    notifications: { feed_url: string; page_url: string } | null;
    /** Digits of a pickup code (merchant staff only; operations setting `pickup_code_length`). */
    pickup_code_length: number | null;
};

/** The deferred shell counters (`shell_counts`): unread notifications, "تحتاج إجراء", and nav count pills. */
export type ShellCounts = {
    notifications: number;
    needs_action: number;
    items: Record<string, number>;
    /** Admin: the late bank's name for the «<bank> · الربط متأخر» shortcut. */
    late_bank: string | null;
};
