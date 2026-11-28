/** The three web portals; each key is also its URL prefix. */
export type PortalKey = 'merchant' | 'bank' | 'admin';

/** The portal the current page belongs to, shared by HandleInertiaRequests. */
export type PortalInfo = {
    key: PortalKey;
    idle_timeout_minutes: number;
};
