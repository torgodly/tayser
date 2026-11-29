import {
    ArrowRight01Icon,
    PackageIcon,
    QrCodeIcon,
    Store01Icon,
    UserMultiple02Icon,
} from '@hugeicons/core-free-icons';
import { Link } from '@inertiajs/react';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';

import { ResultDialog } from '@/components/result-dialog';
import { Icon } from '@/components/ui/icon';
import merchant from '@/routes/merchant';

const STORAGE_KEY = 'tayser.merchant.first-day-dismissed';

function wasDismissed(): boolean {
    try {
        return window.localStorage.getItem(STORAGE_KEY) === '1';
    } catch {
        return false;
    }
}

function rememberDismissed(): void {
    try {
        window.localStorage.setItem(STORAGE_KEY, '1');
    } catch {
        // Storage may be blocked (private mode); the window then shows again next time, which is harmless.
    }
}

const steps = [
    { key: 'products', icon: PackageIcon, href: () => merchant.products.url() },
    {
        key: 'team',
        icon: UserMultiple02Icon,
        href: () => merchant.branches.url(),
    },
    {
        key: 'store',
        icon: Store01Icon,
        href: () => merchant.settings.store.url(),
    },
    { key: 'sale', icon: QrCodeIcon, href: () => merchant.sales.new.url() },
] as const;

/**
 * «ابدأ من هنا» over the home of an active store with no orders yet (MW-1.0 «أول يوم» 4113:17639): ready to sell, and
 * the first steps, each opening its page. Closing hides it on this browser.
 */
export function FirstDayDialog() {
    const { t } = useTranslation('home');
    const [open, setOpen] = useState(() => !wasDismissed());
    const close = () => {
        rememberDismissed();
        setOpen(false);
    };

    return (
        <ResultDialog
            title={t('first_day.title')}
            open={open}
            onOpenChange={(next) => (next ? setOpen(true) : close())}
        >
            <div className="flex flex-col gap-1 rounded-2xl bg-brand-subtle p-5">
                <p className="text-lg font-bold text-foreground">
                    {t('first_day.hero_title')}
                </p>
                <p className="text-sm text-foreground-secondary">
                    {t('first_day.hero_description')}
                </p>
            </div>
            <h3 className="pt-2 text-base font-bold text-foreground">
                {t('first_day.section')}
            </h3>
            <ul className="mb-2 overflow-hidden rounded-2xl bg-subtle">
                {steps.map((step) => (
                    <li
                        key={step.key}
                        className="border-b border-border-subtle last:border-b-0"
                    >
                        <Link
                            href={step.href()}
                            onClick={rememberDismissed}
                            className="flex items-center gap-3 px-4 py-3 outline-none hover:bg-hover focus-visible:shadow-focus"
                        >
                            <Icon
                                icon={step.icon}
                                size="md"
                                className="text-icon-secondary"
                            />
                            <span className="flex min-w-0 flex-1 flex-col">
                                <span className="text-sm font-bold text-foreground">
                                    {t(`first_day.${step.key}`)}
                                </span>
                                <span className="text-xs text-muted-foreground">
                                    {t(`first_day.${step.key}_sub`)}
                                </span>
                            </span>
                            <Icon
                                icon={ArrowRight01Icon}
                                size="sm"
                                className="text-icon-tertiary"
                            />
                        </Link>
                    </li>
                ))}
            </ul>
        </ResultDialog>
    );
}
