import { useTranslation } from 'react-i18next';

import { InfoRows } from '@/components/info-rows';
import { formatAmount, formatMoney, formatPercent } from '@/lib/format';

export type AgreementTerms = {
    rate_bps: number;
    example_price: number;
    example_customer_price: number;
    example_installment: number;
    example_share: number;
    banks: string[];
};

/**
 * «الشروط الأساسية» of MW-0.5 (4107:17394), copy and figures as drawn: the rate p, the worked example in whole dinars
 * («سعرك 3,750 يصبح للزبون 4,500 د.ل»), the monthly transfers, the banks and Tayser's share of an installment.
 */
export function AgreementTermsCard({ terms }: { terms: AgreementTerms }) {
    const { t, i18n } = useTranslation('onboarding');
    const locale = i18n.language;

    return (
        <InfoRows
            heading={t('agreement.terms')}
            rows={[
                {
                    label: t('agreement.rate'),
                    value: t('agreement.rate_value'),
                },
                {
                    label: t('agreement.example', {
                        price: formatAmount(terms.example_price, locale, {
                            decimals: 0,
                        }),
                        customer: formatMoney(
                            terms.example_customer_price,
                            locale,
                            { decimals: 0 },
                        ),
                    }),
                    value: (
                        <bdi dir="ltr">
                            {formatPercent(terms.rate_bps / 100, locale)}
                        </bdi>
                    ),
                },
                {
                    label: t('agreement.transfers'),
                    value: t('agreement.transfers_value'),
                },
                {
                    label: t('agreement.banks'),
                    value: terms.banks.join(t('agreement.list_separator')),
                },
                {
                    label: t('agreement.share', {
                        installment: formatAmount(
                            terms.example_installment,
                            locale,
                        ),
                    }),
                    value: formatMoney(terms.example_share, locale),
                },
            ]}
        />
    );
}
