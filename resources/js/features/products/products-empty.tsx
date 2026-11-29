import { Download04Icon, Invoice03Icon } from '@hugeicons/core-free-icons';
import { useTranslation } from 'react-i18next';

import { EmptyState } from '@/components/empty-state';
import { Button, buttonVariants } from '@/components/ui/button';
import { Card, CardTitle } from '@/components/ui/card';
import { Icon } from '@/components/ui/icon';
import merchant from '@/routes/merchant';

import { SetupSteps } from './setup-steps';
import type { ProductsPageProps } from './types';

const CONDITIONS = ['exists', 'categories', 'price', 'images'] as const;

const shellCard = 'gap-2.5 rounded-xl border-shell-card-border bg-shell-card';

/**
 * A store without products (MW-2.0 «فاضية» 4103:41479): add the first product by hand or with Excel, the publishing
 * conditions (the item exists, Tayser's allowed categories, a price in dinars with tax, at least one image) with the
 * template, and the two steps to start selling.
 */
export function ProductsEmpty({
    setup,
    canManage,
    onNew,
}: {
    setup: ProductsPageProps['setup'];
    canManage: boolean;
    onNew: () => void;
}) {
    const { t } = useTranslation('products');

    return (
        <>
            <Card className={`${shellCard} min-h-95 justify-center`}>
                <EmptyState
                    kind="empty"
                    icon={Invoice03Icon}
                    title={t('empty.title')}
                    description={t('empty.description')}
                    action={
                        canManage ? (
                            <Button onClick={onNew}>
                                {t('empty.add_first')}
                            </Button>
                        ) : undefined
                    }
                />
            </Card>
            <div className="grid grid-cols-1 items-start gap-4.5 lg:grid-cols-[420fr_640fr]">
                <Card className={shellCard}>
                    <CardTitle>{t('conditions.title')}</CardTitle>
                    <dl className="flex flex-col gap-2.5 pt-1">
                        {CONDITIONS.map((key) => (
                            <div
                                key={key}
                                className="flex items-center justify-between gap-3 text-sm"
                            >
                                <dt className="text-foreground-secondary">
                                    {t(`conditions.${key}`)}
                                </dt>
                                <dd className="font-medium text-foreground">
                                    {t(`conditions.${key}_value`)}
                                </dd>
                            </div>
                        ))}
                    </dl>
                    {canManage && (
                        <a
                            href={merchant.products.importTemplate.url()}
                            className={buttonVariants({
                                variant: 'outline',
                                size: 'sm',
                                className: 'self-end',
                            })}
                        >
                            {t('conditions.template')}
                            <Icon icon={Download04Icon} />
                        </a>
                    )}
                </Card>
                <SetupSteps transferAccount={setup?.transfer_account ?? null} />
            </div>
        </>
    );
}
