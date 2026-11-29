import {
    AddCircleIcon,
    Agreement01Icon,
    Analytics01Icon,
    ArrowDataTransferHorizontalIcon,
    Audit01Icon,
    BankIcon,
    BubbleChatIcon,
    Calculator01Icon,
    Calendar03Icon,
    CancelCircleIcon,
    ChartIncreaseIcon,
    DashboardSquare01Icon,
    DeliveryTruck01Icon,
    Files01Icon,
    HelpSquareIcon,
    Home01Icon,
    Invoice03Icon,
    LockKeyIcon,
    MessageMultiple01Icon,
    MoneyReceive01Icon,
    MoneySend01Icon,
    PackageIcon,
    Plug01Icon,
    SecurityCheckIcon,
    Settings01Icon,
    ShieldUserIcon,
    ShoppingBag01Icon,
    ShoppingCart01Icon,
    Store01Icon,
    Task01Icon,
    UserCheck01Icon,
    UserGroupIcon,
    UserMultipleIcon,
    Wallet01Icon,
} from '@hugeicons/core-free-icons';
import type { IconProps } from '@/components/ui/icon';

import type { PortalKey } from '@/types';

type IconGlyph = IconProps['icon'];

/**
 * Rail icons per portal, as drawn on each portal's Sidebar · Tree instance (merchant 4103:40204, bank 4272:14558,
 * admin 4303:185615). Help and settings sit at the rail's bottom on every portal.
 */
export const railIcons: Record<PortalKey, Record<string, IconGlyph>> = {
    merchant: {
        home: Home01Icon,
        sales: ShoppingCart01Icon,
        store: Store01Icon,
        finance: Wallet01Icon,
        help: HelpSquareIcon,
        settings: Settings01Icon,
    },
    bank: {
        home: Home01Icon,
        customers: UserGroupIcon,
        collection: MoneyReceive01Icon,
        merchants: Store01Icon,
        help: HelpSquareIcon,
        settings: Settings01Icon,
    },
    admin: {
        home: Home01Icon,
        parties: UserGroupIcon,
        operations: Files01Icon,
        governance: SecurityCheckIcon,
        help: HelpSquareIcon,
        settings: Settings01Icon,
    },
};

/**
 * Tree page icons. The home groups follow Figma; Figma reuses the home icons as placeholders in the other groups,
 * so those are the kit's choice from the same Hugeicons set (open design question, docs/design-system.md).
 */
export const itemIcons: Record<PortalKey, Record<string, IconGlyph>> = {
    merchant: {
        dashboard: Home01Icon,
        new_sale: AddCircleIcon,
        conversations: BubbleChatIcon,
        reports: Analytics01Icon,
        orders: ShoppingBag01Icon,
        delivery: DeliveryTruck01Icon,
        exchanges: ArrowDataTransferHorizontalIcon,
        limit_requests: ChartIncreaseIcon,
        products: PackageIcon,
        branches: UserMultipleIcon,
        installments: Calendar03Icon,
        tayser_dues: Invoice03Icon,
        accounting: Calculator01Icon,
        help: HelpSquareIcon,
        store_profile: Store01Icon,
        acceptance: Agreement01Icon,
        transfer_account: BankIcon,
        security: LockKeyIcon,
    },
    bank: {
        dashboard: DashboardSquare01Icon,
        tasks: Task01Icon,
        conversations: MessageMultiple01Icon,
        reports: Analytics01Icon,
        activations: UserCheck01Icon,
        customers: UserGroupIcon,
        limit_requests: ChartIncreaseIcon,
        risk: ShieldUserIcon,
        deductions: MoneyReceive01Icon,
        deduction_files: Files01Icon,
        failed_deductions: CancelCircleIcon,
        transfers: MoneySend01Icon,
        merchants: Store01Icon,
        account_changes: BankIcon,
        accounting: Calculator01Icon,
        help: HelpSquareIcon,
        users: UserMultipleIcon,
        integration: Plug01Icon,
        audit: Audit01Icon,
    },
    admin: {
        dashboard: DashboardSquare01Icon,
        tasks: Task01Icon,
        tickets: MessageMultiple01Icon,
        customers: UserGroupIcon,
        merchants: Store01Icon,
        banks: BankIcon,
        orders: ShoppingBag01Icon,
        catalog: PackageIcon,
        finance: Wallet01Icon,
        risk: ShieldUserIcon,
        reports: Analytics01Icon,
        audit: Audit01Icon,
        settings: Settings01Icon,
        help: HelpSquareIcon,
        team: UserMultipleIcon,
        policies: SecurityCheckIcon,
    },
};

/** The page icon for a nav item, with the dashboard icon as a safe fallback for an unknown key. */
export function itemIcon(portal: PortalKey, key: string): IconGlyph {
    return itemIcons[portal][key] ?? DashboardSquare01Icon;
}
