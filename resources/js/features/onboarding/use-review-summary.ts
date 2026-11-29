import {
    BankIcon,
    File02Icon,
    IdIcon,
    Location01Icon,
    Settings02Icon,
    Store01Icon,
} from '@hugeicons/core-free-icons';
import { useTranslation } from 'react-i18next';

import type { IconProps } from '@/components/ui/icon';
import { stepSlug, type StepSlug } from '@/features/onboarding/step-slugs';
import type { Application } from '@/features/onboarding/types';
import { formatDate } from '@/lib/format';

export type ReviewItem = {
    key: string;
    icon: IconProps['icon'];
    title: string;
    detail: string;
    /** The step that edits it; the verified phone cannot be edited. */
    step: StepSlug | null;
};

/** One line per part of the application for the review (MW-0.4 step 8), each opening the step that edits it. */
export function useReviewSummary(application: Application): ReviewItem[] {
    const { t, i18n } = useTranslation('onboarding');
    const register = application.commercial_register;
    const branches = application.branches;
    const sales = application.sales_settings;
    const account = application.transfer_account;
    const uploaded = application.documents.filter(
        (document) => document.uploaded,
    ).length;
    const branchesDetail = (): string => {
        const name = branches[0]?.name ?? '';
        // «فرعان · الرئيسي قرجي», but never «الرئيسي الفرع الرئيسي» when the branch is already named so.
        const named = name.includes(t('review.main'));
        const main = named ? name : `${t('review.main')} ${name}`;

        if (branches.length === 1) {
            return t('review.branches_value_one', { main: name });
        }

        return branches.length === 2
            ? t('review.branches_value_two', { main })
            : t('review.branches_value', { count: branches.length, main });
    };
    const salesDetail = (): string => {
        if (sales === null) {
            return '';
        }

        const methods =
            sales.offers_delivery && sales.offers_pickup
                ? 'delivery_and_pickup'
                : sales.offers_delivery
                  ? 'delivery_only'
                  : 'pickup_only';

        return t('review.sales_value', {
            mode: t(`sales.${sales.acceptance_mode}`),
            months: t('review.months_list', {
                list: sales.plan_months.join(t('review.and')),
            }),
            methods: t(`review.${methods}`),
        });
    };

    return [
        {
            key: 'phone',
            icon: Store01Icon,
            title: t('review.phone'),
            // As drawn: «+218 91 234 5678 · مؤكد».
            detail: t('review.phone_value', {
                phone: application.owner_phone.replace(/^0/, '+218 '),
            }),
            step: null,
        },
        {
            key: 'business',
            icon: Store01Icon,
            title: t('steps.2'),
            detail: [
                application.business?.trade_name,
                application.business?.category,
            ]
                .filter(Boolean)
                .join(' · '),
            step: stepSlug(2),
        },
        {
            key: 'register',
            icon: IdIcon,
            title: t('steps.1'),
            detail:
                register === null
                    ? ''
                    : t('review.cr_value', {
                          cr: register.cr_number,
                          date: formatDate(register.expires_on, i18n.language, {
                              month: 'long',
                              year: 'numeric',
                          }),
                      }),
            step: stepSlug(1),
        },
        {
            key: 'passport',
            icon: IdIcon,
            title: t('steps.3'),
            detail: [
                application.passport?.full_name,
                application.passport?.passport_number,
            ]
                .filter(Boolean)
                .join(' · '),
            step: stepSlug(3),
        },
        {
            key: 'branches',
            icon: Location01Icon,
            title: t('steps.4'),
            detail: branchesDetail(),
            step: stepSlug(4),
        },
        {
            key: 'documents',
            icon: File02Icon,
            title: t('steps.5'),
            detail: t('review.documents_value', {
                uploaded,
                total: application.documents.length,
            }),
            step: stepSlug(5),
        },
        {
            key: 'account',
            icon: BankIcon,
            title: t('steps.6'),
            detail:
                account === null
                    ? ''
                    : `${account.bank?.name ?? ''} · ${account.iban_masked}`,
            step: stepSlug(6),
        },
        {
            key: 'sales',
            icon: Settings02Icon,
            title: t('steps.7'),
            detail: salesDetail(),
            step: stepSlug(7),
        },
    ];
}
