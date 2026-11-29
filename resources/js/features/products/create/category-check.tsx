import { CancelCircleIcon, Tick02Icon } from '@hugeicons/core-free-icons';
import { useTranslation } from 'react-i18next';

import { Icon } from '@/components/ui/icon';
import { formatList, formatNumber } from '@/lib/format';
import { cn } from '@/lib/utils';

import type { CategoryOption } from '../types';

/**
 * The chosen category's condition (MW-2.2 4103:42271): «الفئة متاحة للتقسيط» with the plan lengths the store offers,
 * or, outside installments, cash only when Tayser allows it (4119:26537).
 */
export function CategoryCheck({
    category,
    months,
}: {
    category: CategoryOption;
    months: number[];
}) {
    const { t, i18n } = useTranslation('products');
    const ok = category.installments_allowed;

    return (
        <div className="flex items-center gap-3 border-b border-border-subtle py-3">
            <span
                className={cn(
                    'flex size-7 shrink-0 items-center justify-center rounded-full',
                    ok
                        ? 'bg-success-subtle text-icon-success'
                        : 'bg-destructive-subtle text-icon-destructive',
                )}
            >
                <Icon icon={ok ? Tick02Icon : CancelCircleIcon} size="sm" />
            </span>
            <span className="flex flex-1 flex-col gap-0.5">
                <span className="text-sm font-bold text-foreground">
                    {t(ok ? 'create.category_ok' : 'create.category_cash_only')}
                </span>
                <span className="text-xs text-muted-foreground">
                    {ok
                        ? t('create.category_months', {
                              category: category.name,
                              months: formatList(
                                  months.map((each) =>
                                      formatNumber(each, i18n.language),
                                  ),
                                  i18n.language,
                              ),
                          })
                        : t(
                              category.cash_allowed
                                  ? 'create.category_cash_reason'
                                  : 'create.category_no_sale',
                              { category: category.name },
                          )}
                </span>
            </span>
            <span className="text-xs text-muted-foreground">
                {t('create.installments')}
            </span>
        </div>
    );
}
