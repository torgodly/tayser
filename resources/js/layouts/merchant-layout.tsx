import { PlusSignIcon, QrCodeIcon } from '@hugeicons/core-free-icons';
import { router, usePage } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';
import { useTranslation } from 'react-i18next';

import { HandoverDialog } from '@/features/handover/handover-dialog';
import { HomeBranchDialog } from '@/features/merchant-home/home-branch-dialog';
import { OfflineDialog } from '@/features/merchant-home/offline-dialog';
import { PortalLayout } from '@/layouts/portal-layout';
import type { ShellCreateAction } from '@/layouts/shell/shell-context';
import merchant from '@/routes/merchant';

/** Pages that draw their own «بدون اتصال» window (MW-2.0 4234:128064, MW-3.0 4234:128343, MW-4.0 4234:128592, MW-6.0 4234:129090), so the shell's (4113:18031) stays out. */
const OWN_OFFLINE = [
    'merchant/products',
    'merchant/orders',
    'merchant/delivery',
    'merchant/exchanges',
    'merchant/installments',
    'merchant/bank-transfers',
];

type BranchProps = {
    branches?: { public_id: string; name: string }[];
    selected_branch?: string | null;
};

/**
 * The merchant portal's persistent shell. The global actions live in the shell, not in each page header (MW-1.0
 * 4103:40202 shows only the page's own action): «إنشاء جديد» (the «+», the dashed button, N) offers «بيع جديد» and
 * «سلّم برمز الاستلام» (MW-1.4), «بانتظار ردّك» is the sidebar shortcut, and on the home the owner's context card
 * switches the branch shown (4132:43466). The offline window (4113:18031) covers every page.
 */
export function MerchantLayout({ children }: { children: ReactNode }) {
    const { t } = useTranslation(['shell', 'home']);
    const page = usePage<BranchProps>();
    const { shell, selected_branch: selected = null } = page.props;
    // The branch switcher is the home's (4132:43466): other pages keep their own branch filters.
    const branches =
        page.component === 'merchant/dashboard'
            ? (page.props.branches ?? [])
            : [];
    const [handoverOpen, setHandoverOpen] = useState(false);
    const [branchOpen, setBranchOpen] = useState(false);
    const items =
        shell?.navigation.groups.flatMap((group) => group.items) ?? [];
    const can = (key: string) => items.some((item) => item.key === key);
    const actions: ShellCreateAction[] = [
        ...(can('new_sale')
            ? [
                  {
                      key: 'new_sale',
                      label: t('home:new_sale'),
                      icon: PlusSignIcon,
                      onSelect: () => router.visit(merchant.sales.new.url()),
                  },
              ]
            : []),
        ...(can('delivery')
            ? [
                  {
                      key: 'handover',
                      label: t('shell:handover'),
                      icon: QrCodeIcon,
                      onSelect: () => setHandoverOpen(true),
                  },
              ]
            : []),
    ];
    const selectedName =
        branches.find((branch) => branch.public_id === selected)?.name ??
        t('home:all_branches');

    return (
        <PortalLayout
            portal="merchant"
            homeUrl={merchant.dashboard.url()}
            logoutUrl={merchant.logout.url()}
            keepAliveUrl={merchant.session.keepAlive.url()}
            shellExtras={{
                createActions: actions,
                contextSwitch:
                    branches.length > 0
                        ? {
                              line: selectedName,
                              label: t('home:choose_branch_current', {
                                  branch: selectedName,
                              }),
                              onOpen: () => setBranchOpen(true),
                          }
                        : null,
            }}
            overlays={
                <>
                    <HandoverDialog
                        open={handoverOpen}
                        onOpenChange={setHandoverOpen}
                        codeLength={shell?.pickup_code_length ?? 4}
                    />
                    {branches.length > 0 && (
                        <HomeBranchDialog
                            open={branchOpen}
                            onOpenChange={setBranchOpen}
                            branches={branches}
                            selected={selected}
                        />
                    )}
                    {!OWN_OFFLINE.includes(page.component) && <OfflineDialog />}
                </>
            }
        >
            {children}
        </PortalLayout>
    );
}
