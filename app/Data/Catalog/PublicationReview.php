<?php

declare(strict_types=1);

namespace App\Data\Catalog;

/**
 * The pre-publish review (MW-2.2 «قبل النشر»): each publishing condition and whether it is met,
 * plus the customer price and installments the product will show. It is a preview for the
 * merchant, not a Tayser approval (rules R2.2).
 */
final readonly class PublicationReview
{
    public const string HAS_IMAGE = 'has_image';

    public const string CATEGORY_ACTIVE = 'category_active';

    public const string HAS_PRICE = 'has_price';

    public const string HAS_PLAN = 'has_plan';

    public const string CASH_AVAILABLE = 'cash_available';

    /**
     * @param  array<string, bool>  $conditions
     */
    public function __construct(
        public array $conditions,
        public CustomerPriceQuote $quote,
    ) {}

    public function isReady(): bool
    {
        return ! in_array(false, $this->conditions, true);
    }

    /**
     * @return list<string>
     */
    public function unmetConditions(): array
    {
        return array_keys(array_filter($this->conditions, fn (bool $met): bool => ! $met));
    }
}
