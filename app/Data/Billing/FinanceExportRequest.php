<?php

declare(strict_types=1);

namespace App\Data\Billing;

use App\Enums\Billing\BillingRefusalReason;
use App\Enums\Billing\FinanceExportType;
use App\Exceptions\Billing\BillingRefused;
use App\Models\Merchant;
use Carbon\CarbonImmutable;

/**
 * What to export (MW-7.6 «ماذا تريد أن تصدّر؟», A-7.3): the kind of file, the store it is about (none
 * for Tayser's platform-wide file) and the period of Tripoli days, at most a year.
 */
final readonly class FinanceExportRequest
{
    public const int MAX_DAYS = 366;

    public function __construct(
        public FinanceExportType $type,
        public ?Merchant $merchant,
        public CarbonImmutable $from,
        public CarbonImmutable $until,
    ) {
        if ($until->lessThan($from) || $from->diffInDays($until) > self::MAX_DAYS) {
            throw new BillingRefused(BillingRefusalReason::InvalidPeriod);
        }
    }

    public function fileName(): string
    {
        return sprintf('tayser-%s-%s-%s.xlsx', $this->type->value, $this->from->format('Ymd'), $this->until->format('Ymd'));
    }
}
