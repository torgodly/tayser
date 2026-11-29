import type { PortalKey, Shell, ShellCounts, User } from '@/types';

/** Demo-seed personas and the portals' nav registries (as the server sends them) for the kit's shell preview. */
type SamplePortal = { shell: Shell; counts: ShellCounts; user: User };

const page = (key: string, current = false) => ({
    key,
    href: `#${key}`,
    current,
});

const group = (
    key: string,
    items: string[],
    bottom = false,
    current?: string,
) => ({
    key,
    bottom,
    items: items.map((item) => page(item, item === current)),
});

const user = (name: string, organization: string, role: string): User => ({
    public_id: '01JDEMO',
    name,
    organization,
    role,
    permissions: [],
});

export const sampleShells: Record<PortalKey, SamplePortal> = {
    merchant: {
        user: user(
            'هدى القماطي',
            'الريادة للإلكترونيات',
            'merchant.branch_manager',
        ),
        counts: {
            notifications: 3,
            needs_action: 13,
            items: { orders: 3, conversations: 2, limit_requests: 1 },
            late_bank: null,
        },
        shell: {
            notifications: null,
            pickup_code_length: null,
            context: {
                organization: 'الريادة للإلكترونيات',
                branch: 'فرع قرجي',
                team: null,
            },
            navigation: {
                current: { group: 'home', item: 'dashboard' },
                shortcuts: [
                    { key: 'awaiting_reply', tone: 'warning', href: '#orders' },
                    { key: 'low_stock', tone: 'danger', href: '#products' },
                ],
                groups: [
                    group(
                        'home',
                        ['dashboard', 'new_sale', 'conversations', 'reports'],
                        false,
                        'dashboard',
                    ),
                    group('sales', [
                        'orders',
                        'delivery',
                        'exchanges',
                        'limit_requests',
                    ]),
                    group('store', ['products', 'branches']),
                    group('finance', [
                        'installments',
                        'tayser_dues',
                        'accounting',
                    ]),
                    group('help', ['help'], true),
                    group(
                        'settings',
                        [
                            'store_profile',
                            'acceptance',
                            'transfer_account',
                            'security',
                        ],
                        true,
                    ),
                ],
            },
        },
    },
    bank: {
        user: user('محمد الحاسي', 'مصرف الجمهورية', 'bank.activation_officer'),
        counts: {
            notifications: 5,
            needs_action: 9,
            items: {
                tasks: 9,
                conversations: 1,
                activations: 14,
                limit_requests: 4,
                risk: 7,
                deduction_files: 1,
                failed_deductions: 12,
                account_changes: 1,
            },
            late_bank: null,
        },
        shell: {
            notifications: null,
            pickup_code_length: null,
            context: {
                organization: 'مصرف الجمهورية',
                branch: 'فرع طرابلس',
                team: null,
            },
            navigation: {
                current: { group: 'customers', item: 'activations' },
                shortcuts: [
                    {
                        key: 'overdue_activations',
                        tone: 'warning',
                        href: '#activations',
                    },
                    {
                        key: 'limit_needs_manager',
                        tone: 'danger',
                        href: '#limit_requests',
                    },
                ],
                groups: [
                    group('home', [
                        'dashboard',
                        'tasks',
                        'conversations',
                        'reports',
                    ]),
                    group(
                        'customers',
                        ['activations', 'customers', 'limit_requests', 'risk'],
                        false,
                        'activations',
                    ),
                    group('collection', [
                        'deductions',
                        'deduction_files',
                        'failed_deductions',
                        'transfers',
                    ]),
                    group('merchants', [
                        'merchants',
                        'account_changes',
                        'accounting',
                    ]),
                    group('help', ['help'], true),
                    group('settings', ['users', 'integration', 'audit'], true),
                ],
            },
        },
    },
    admin: {
        user: user('نادية السويحلي', 'تيسير', 'tayser.operations'),
        counts: {
            notifications: 0,
            needs_action: 14,
            items: {
                tasks: 14,
                tickets: 6,
                merchants: 3,
                banks: 1,
                finance: 5,
                risk: 4,
                settings: 1,
            },
            late_bank: 'مصرف الوحدة',
        },
        shell: {
            notifications: null,
            pickup_code_length: null,
            context: {
                organization: 'تيسير',
                branch: null,
                team: 'operations',
            },
            navigation: {
                current: { group: 'home', item: 'dashboard' },
                shortcuts: [
                    { key: 'bank_link_late', tone: 'danger', href: '#banks' },
                    {
                        key: 'merchant_applications',
                        tone: 'info',
                        href: '#merchants',
                    },
                ],
                groups: [
                    group(
                        'home',
                        ['dashboard', 'tasks', 'tickets'],
                        false,
                        'dashboard',
                    ),
                    group('parties', ['customers', 'merchants', 'banks']),
                    group('operations', ['orders', 'catalog', 'finance']),
                    group('governance', [
                        'risk',
                        'reports',
                        'audit',
                        'settings',
                    ]),
                    group('help', ['help'], true),
                    group('settings', ['team', 'policies'], true),
                ],
            },
        },
    },
};
