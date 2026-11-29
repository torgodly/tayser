import { Clock01Icon, Tick02Icon } from '@hugeicons/core-free-icons';
import { useTranslation } from 'react-i18next';

import { Card, CardTitle } from '@/components/ui/card';
import { Icon } from '@/components/ui/icon';
import { cn } from '@/lib/utils';

/**
 * «خطوتان وتبدأ البيع» (MW-2.0 4103:41488): Check Row · Shell rows (28 px tone circle, Body/MD/Bold title, Body/SM
 * line, Border/Subtle below): add the products, set each branch's stock, and the transfer account (done once the
 * store has one, with its masked number).
 */
export function SetupSteps({
    transferAccount,
}: {
    transferAccount: { bank: string; last4: string } | null;
}) {
    const { t } = useTranslation('products');
    const steps = [
        { key: 'products', done: false, sub: t('setup.products_sub') },
        { key: 'stock', done: false, sub: t('setup.stock_sub') },
        {
            key: 'account',
            done: transferAccount !== null,
            sub:
                transferAccount === null
                    ? t('setup.account_missing')
                    : t('setup.account_sub', transferAccount),
        },
    ];

    return (
        <Card className="gap-2 rounded-xl border-shell-card-border bg-shell-card">
            <CardTitle>{t('setup.title')}</CardTitle>
            <ol className="flex flex-col">
                {steps.map((step) => (
                    <li
                        key={step.key}
                        className="flex items-center gap-3 border-b border-border-subtle py-3.5"
                    >
                        <span
                            className={cn(
                                'flex size-7 shrink-0 items-center justify-center rounded-full',
                                step.done
                                    ? 'bg-success-subtle text-icon-success'
                                    : 'bg-muted text-icon-tertiary',
                            )}
                        >
                            <Icon
                                icon={step.done ? Tick02Icon : Clock01Icon}
                                size="sm"
                            />
                        </span>
                        <span className="flex flex-col gap-0.5">
                            <span className="text-sm font-bold text-foreground">
                                {t(`setup.${step.key}`)}
                            </span>
                            <bdi className="text-xs text-muted-foreground">
                                {step.sub}
                            </bdi>
                        </span>
                        {step.done && (
                            <span className="sr-only">{t('setup.done')}</span>
                        )}
                    </li>
                ))}
            </ol>
        </Card>
    );
}
