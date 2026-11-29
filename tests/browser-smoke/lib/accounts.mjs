/**
 * The demo accounts the crawler signs in as (database/seeders/DemoSeeder.php, password DEMO_PASSWORD): every merchant
 * and bank role that works in the portal day to day, the admin general manager and one narrow admin role (content).
 * Pick some with SMOKE_ROLES=merchant-owner,bank-manager (add `guest` for the public pages).
 */
export const ACCOUNTS = [
    { key: 'merchant-owner', portal: 'merchant', phone: '+218941000001' },
    {
        key: 'merchant-branch-manager',
        portal: 'merchant',
        phone: '+218941000020',
    },
    { key: 'merchant-seller', portal: 'merchant', phone: '+218941000030' },
    { key: 'bank-manager', portal: 'bank', phone: '+218921000001' },
    { key: 'bank-activation-officer', portal: 'bank', phone: '+218921000002' },
    { key: 'bank-collection-officer', portal: 'bank', phone: '+218921000003' },
    { key: 'admin-general-manager', portal: 'admin', phone: '+218911000001' },
    { key: 'admin-content', portal: 'admin', phone: '+218911000006' },
];
