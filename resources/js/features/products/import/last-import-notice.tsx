import { Link, router } from '@inertiajs/react';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';

import {
    Alert,
    AlertActions,
    AlertDescription,
    AlertTitle,
    alertActionVariants,
} from '@/components/ui/alert';
import { formatNumber } from '@/lib/format';
import merchant from '@/routes/merchant';

import type { ProductsPageProps } from '../types';

/**
 * «آخر استيراد» on the list (MW-2.3): the week's latest import that left rows to fix, with its page (the rows, the
 * problem and how to fix each, 4103:41515) and its errors file, so the merchant can fix and upload again. Its close
 * hides it at once and is remembered on the account (DismissLastImportNotice) until a later import needs fixing.
 */
export function LastImportNotice({
    last,
}: {
    last: NonNullable<ProductsPageProps['last_import']>;
}) {
    const { t, i18n } = useTranslation('products');
    const [dismissed, setDismissed] = useState(false);

    if (dismissed) {
        return null;
    }

    return (
        <Alert
            tone="warning"
            onClose={() => {
                setDismissed(true);
                router.post(
                    merchant.products.imports.notice.dismiss.url(),
                    {},
                    {
                        preserveScroll: true,
                        preserveState: true,
                        only: ['last_import'],
                    },
                );
            }}
        >
            <AlertTitle>
                {t('import.last_title', { file: last.file_name ?? '' })}
            </AlertTitle>
            <AlertDescription>
                {t('import.last_description', {
                    count: last.error_rows,
                    formatted: formatNumber(last.error_rows, i18n.language),
                })}
            </AlertDescription>
            <AlertActions>
                <Link
                    href={merchant.products.imports.show.url(last.public_id)}
                    className={alertActionVariants()}
                >
                    {t('import.last_view')}
                </Link>
                <a
                    href={merchant.products.imports.errors.url(last.public_id)}
                    className={alertActionVariants({ variant: 'secondary' })}
                >
                    {t('import.download_errors')}
                </a>
            </AlertActions>
        </Alert>
    );
}
