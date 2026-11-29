<?php

declare(strict_types=1);

namespace App\Support\Billing;

use App\Data\Ledger\LedgerPeriod;
use App\Settings\PlatformSettings;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * The dates of Tayser's share billing, all Tripoli calendar days (ADR 0001 §8, rules.md R5.6): an
 * invoice for a month is issued on the 1st of the next month and due `dunning_reminder_days` after
 * the month ends; the reminder goes out the day after that, and a suspension of installment selling
 * is suggested `dunning_suspend_days` after the month ends. With auto-debit, the debit runs 5 days
 * after the invoice reached the owner (MW-7.2).
 */
final readonly class BillingCalendar
{
    public const int PRE_DEBIT_NOTICE_DAYS = 5;

    public const int VERIFICATION_BUSINESS_DAYS = 1;

    public function __construct(private PlatformSettings $settings) {}

    public static function today(?CarbonInterface $now = null): CarbonImmutable
    {
        return CarbonImmutable::instance($now ?? CarbonImmutable::now())->setTimezone(LedgerPeriod::businessTimezone())->startOfDay();
    }

    public static function monthOf(CarbonInterface $day): CarbonImmutable
    {
        return LedgerPeriod::monthStart($day);
    }

    public static function issuedOn(CarbonImmutable $period): CarbonImmutable
    {
        return $period->addMonth();
    }

    public static function lastDay(CarbonImmutable $period): CarbonImmutable
    {
        return $period->addMonth()->subDay();
    }

    public function dueOn(CarbonImmutable $period): CarbonImmutable
    {
        return self::lastDay($period)->addDays($this->settings->dunning_reminder_days);
    }

    /**
     * The first day a suspension of installment selling may be suggested for an unpaid invoice.
     */
    public function suspensionFrom(CarbonImmutable $period): CarbonImmutable
    {
        return self::lastDay($period)->addDays($this->settings->dunning_suspend_days);
    }

    public static function autoDebitOn(CarbonImmutable $noticeDay): CarbonImmutable
    {
        return $noticeDay->addDays(self::PRE_DEBIT_NOTICE_DAYS);
    }

    /**
     * When finance owes the owner an answer on a reported payment: one business day later in
     * Tripoli, skipping the Libyan weekend (Friday and Saturday). Stored UTC.
     */
    public static function verifyBy(CarbonInterface $reportedAt): CarbonImmutable
    {
        $due = CarbonImmutable::instance($reportedAt)->setTimezone(LedgerPeriod::businessTimezone());
        $added = 0;

        while ($added < self::VERIFICATION_BUSINESS_DAYS) {
            $due = $due->addDay();
            $added += $due->isFriday() || $due->isSaturday() ? 0 : 1;
        }

        return $due->utc();
    }

    public static function reference(CarbonImmutable $period, int $sequence): string
    {
        return sprintf('INV-TS-%s-%04d', $period->format('Y-m'), $sequence);
    }
}
