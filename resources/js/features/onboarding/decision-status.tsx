import {
    CancelCircleIcon,
    CheckmarkCircle02Icon,
} from '@hugeicons/core-free-icons';
import { Form, Link } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

import { InfoRows } from '@/components/info-rows';
import { ResultPanel } from '@/components/result-panel';
import { SupportLink } from '@/components/support-link';
import { Button, buttonVariants } from '@/components/ui/button';
import type { Application } from '@/features/onboarding/types';
import { formatPercent } from '@/lib/format';
import merchant from '@/routes/merchant';
import { focusFirstError } from '@/lib/focus-first-error';

/**
 * MW-0.6 «الطلب مرفوض» (4107:17443: the reason and the way back, data kept) and «المتجر مفعّل» (4107:17540: selling
 * from today; the owner signs in with the invitation texted on approval to add products and invite the team).
 */
export function DecisionStatus({ application }: { application: Application }) {
    const { t, i18n } = useTranslation('onboarding');

    if (application.status === 'rejected') {
        const reason =
            application.rejection?.note ?? application.rejection?.reason ?? '';

        return (
            <ResultPanel
                layout="screen"
                tone="danger"
                icon={CancelCircleIcon}
                title={t('status.rejected_title')}
                description={t('status.rejected_description', { reason })}
                actions={
                    <>
                        <Form
                            onError={() => focusFirstError()}
                            noValidate
                            {...merchant.application.reapply.form()}
                            className="flex"
                        >
                            {({ processing }) => (
                                <Button
                                    type="submit"
                                    size="lg"
                                    className="w-full"
                                    loading={processing}
                                >
                                    {t('status.reapply')}
                                </Button>
                            )}
                        </Form>
                        <SupportLink />
                    </>
                }
            />
        );
    }

    const account = application.transfer_account;

    return (
        <ResultPanel
            layout="screen"
            tone="success"
            icon={CheckmarkCircle02Icon}
            title={t('status.activated_title')}
            description={t('status.activated_description')}
            actions={
                <>
                    <Link
                        href={merchant.products()}
                        className={buttonVariants({ size: 'lg' })}
                    >
                        {t('status.first_product')}
                    </Link>
                    <Link
                        href={merchant.branches()}
                        className={buttonVariants({
                            variant: 'secondary',
                            size: 'lg',
                        })}
                    >
                        {t('status.invite')}
                    </Link>
                </>
            }
        >
            <InfoRows
                rows={[
                    {
                        label: t('status.merchant_number'),
                        value: application.reference,
                    },
                    {
                        label: t('status.rate'),
                        value: (
                            <bdi dir="ltr">
                                {formatPercent(
                                    (application.rate_bps ?? 0) / 100,
                                    i18n.language,
                                )}
                            </bdi>
                        ),
                    },
                    ...(account === null
                        ? []
                        : [
                              {
                                  label: t('status.account'),
                                  value: t('status.account_value', {
                                      bank: account.bank?.name ?? '',
                                      iban: account.iban_masked,
                                  }),
                              },
                          ]),
                ]}
            />
        </ResultPanel>
    );
}
