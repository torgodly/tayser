import { router } from '@inertiajs/react';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';

import { ResultDialog } from '@/components/result-dialog';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { FormMessage } from '@/components/form-message';
import { formatList, formatMoney, formatNumber } from '@/lib/format';
import merchant from '@/routes/merchant';

import type { PublicationReview } from '../types';
import { ReviewCondition } from './review-condition';

/**
 * «قبل النشر» (MW-2.2 4119:26344): a quick review before publishing: the price with the customer's price, the
 * category, the stock and the images, each met or not, and what customers will be offered. A category outside
 * installments sells for cash only, with the reason (4119:26537). Not a Tayser approval.
 */
export function PublishReviewDialog({
    review,
    onClose,
}: {
    review: PublicationReview;
    onClose: () => void;
}) {
    const { t, i18n } = useTranslation('products');
    const [processing, setProcessing] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const number = (value: number) => formatNumber(value, i18n.language);
    const money = (dirham: number | null) =>
        dirham === null ? '—' : formatMoney(dirham, i18n.language);
    const c = review.conditions;
    const customer = review.installments
        ? review.quote.installment_price
        : review.quote.cash_price;
    const rows = [
        {
            key: 'price',
            met: c.has_price === true,
            detail: t('review.price_detail', {
                price: money(review.price),
                customer: money(customer),
            }),
        },
        {
            key: review.installments ? 'category' : 'cash',
            met:
                c.category_active === true &&
                c.has_plan === true &&
                c.cash_available === true,
            detail: t('review.category_detail', { category: review.category }),
        },
        {
            key: 'stock',
            met: review.stock > 0,
            detail: t('review.pieces', {
                count: review.stock,
                formatted: number(review.stock),
            }),
        },
        {
            key: 'image',
            met: c.has_image === true,
            detail: t('review.images_count', {
                count: review.images,
                formatted: number(review.images),
            }),
        },
    ];
    const publish = () =>
        router.post(
            merchant.products.publication.store.url(review.public_id),
            {},
            {
                onStart: () => setProcessing(true),
                onFinish: () => setProcessing(false),
                onError: (errors) => setError(Object.values(errors)[0] ?? null),
            },
        );

    return (
        <ResultDialog
            title={t('review.title')}
            open
            onOpenChange={(open) => !open && onClose()}
            actions={
                <>
                    <Button
                        size="xl"
                        loading={processing}
                        disabled={!review.ready}
                        onClick={publish}
                    >
                        {t('review.publish')}
                    </Button>
                    <Button
                        size="xl"
                        variant="ghost"
                        onClick={() =>
                            router.get(
                                merchant.products.url({
                                    query: {
                                        product: review.public_id,
                                        panel: 'edit',
                                    },
                                }),
                            )
                        }
                    >
                        {t('review.edit')}
                    </Button>
                </>
            }
        >
            {!review.installments && (
                <Alert tone="danger">
                    <AlertTitle>{t('review.cash_only_title')}</AlertTitle>
                    <AlertDescription>
                        {t('review.cash_only_description', {
                            category: review.category,
                        })}
                    </AlertDescription>
                </Alert>
            )}
            <Badge
                tone={review.ready ? 'success' : 'danger'}
                className="self-start"
            >
                {t(review.ready ? 'review.ready' : 'review.not_ready')}
            </Badge>
            <div className="flex flex-col gap-1">
                <p className="text-2xl font-bold text-foreground">
                    {review.name}
                </p>
                <p className="text-sm text-foreground-secondary">
                    {review.installments && review.months.length > 0
                        ? t('review.offer_installments', {
                              months: formatList(
                                  review.months.map(number),
                                  i18n.language,
                              ),
                          })
                        : t('review.offer_cash')}
                </p>
            </div>
            <ul className="flex flex-col gap-3">
                {rows.map((row) => (
                    <ReviewCondition
                        key={row.key}
                        met={row.met}
                        title={t(`review.${row.key}`)}
                        detail={row.detail}
                        state={t(row.met ? 'review.met' : 'review.unmet')}
                    />
                ))}
            </ul>
            {error !== null && <FormMessage>{error}</FormMessage>}
        </ResultDialog>
    );
}
