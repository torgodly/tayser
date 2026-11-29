<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Actions\Billing\IssueTayserInvoice;
use App\Actions\TayserShare\AccrueTayserShare;
use App\Data\Billing\MerchantPaymentDetails;
use App\Data\TayserShare\ShareAccrualData;
use App\Enums\Billing\PaymentMethod;
use App\Enums\Identity\MerchantRole;
use App\Enums\Identity\TayserRole;
use App\Enums\Ledger\SaleType;
use App\Models\Merchant;
use App\Models\ShareAccrual;
use App\Models\TayserInvoice;
use App\Models\TayserOrganization;
use App\Models\User;
use App\Support\Money\Lyd;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;

/**
 * Share-billing scenarios as they happen: الريادة at p = 20% with its owner, Tayser finance and the
 * general manager; accruals through the real AccrueTayserShare (on test-only sources), invoices
 * through IssueTayserInvoice, payments entered as finance or the owner would.
 */
final class Billing
{
    public function __construct(
        public TayserOrganization $tayser,
        public Merchant $merchant,
        public User $owner,
        public User $finance,
        public User $manager,
    ) {}

    public static function riyada(): self
    {
        $tayser = TayserOrganization::query()->first() ?? TayserOrganization::factory()->create();
        $merchant = Merchant::factory()->create(['trade_name' => 'الريادة للإلكترونيات', 'rate_bps' => 2000]);

        return new self(
            $tayser,
            $merchant,
            staffMember(MerchantRole::Owner, $merchant),
            staffMember(TayserRole::Finance, $tayser),
            staffMember(TayserRole::GeneralManager, $tayser),
        );
    }

    /**
     * A `toThrow()` check that the policy refused with 403 (deny) or 404 (not found).
     *
     * @return Closure(AuthorizationException): void
     */
    public static function denied(int $status): Closure
    {
        return function (AuthorizationException $denied) use ($status): void {
            expect($denied->status() ?? 403)->toBe($status);
        };
    }

    public static function at(string $tripoliTime): CarbonImmutable
    {
        return CarbonImmutable::parse($tripoliTime, 'Africa/Tripoli');
    }

    public function accrue(SaleType $type, string $amount, string $tripoliTime, ?Model $source = null, ?Merchant $merchant = null): ShareAccrual
    {
        return AccrueTayserShare::run(new ShareAccrualData(
            $merchant ?? $this->merchant, $source ?? FakeLedgerSource::record(), $type, Lyd::of($amount), 2000, self::at($tripoliTime),
        ));
    }

    /**
     * rules.md §5, November 2026: installments transferred 46,800.00 (share 7,800.00) and cash
     * sales of 19,800.00 (share 1,800.00), 9,600.00 in all.
     */
    public function november(): void
    {
        foreach (['2026-11-25 09:00', '2026-11-26 09:00', '2026-11-28 09:00'] as $at) {
            $this->accrue(SaleType::Installment, '15,600.00', $at);
        }

        foreach (range(1, 5) as $day) {
            $this->accrue(SaleType::Cash, '3,960.00', "2026-11-0{$day} 12:00");
        }
    }

    /**
     * Issues the month's invoice on a given Tripoli day (travelling there).
     */
    public function issue(string $month = '2026-11', string $on = '2026-12-01 00:20'): ?TayserInvoice
    {
        test()->travelTo(self::at($on));

        return IssueTayserInvoice::run($this->merchant, self::at("{$month}-01"));
    }

    public function payment(string $amount, ?TayserInvoice $invoice = null, PaymentMethod $method = PaymentMethod::Transfer, string $paidOn = '2026-12-03', ?string $reference = 'JMH-TR-55812'): MerchantPaymentDetails
    {
        return new MerchantPaymentDetails($this->merchant, Lyd::of($amount), $method, self::at($paidOn), $reference, $invoice);
    }
}
