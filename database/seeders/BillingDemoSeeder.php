<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Actions\Billing\IssueTayserInvoices;
use App\Actions\Billing\RecordMerchantPayment;
use App\Actions\Billing\RunShareDunning;
use App\Actions\TayserShare\AccrueTayserShare;
use App\Data\Billing\MerchantPaymentDetails;
use App\Data\TayserShare\ShareAccrualData;
use App\Enums\Billing\PaymentMethod;
use App\Enums\Identity\TayserRole;
use App\Enums\Ledger\SaleType;
use App\Models\Branch;
use App\Models\Merchant;
use App\Models\TayserInvoice;
use App\Models\User;
use App\Support\Money\Lyd;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Tayser share billing as of 3 December 2026, replayed through the real actions on a fixed clock:
 * الريادة's November of rules.md §5 (installments 46,800.00 and cash 19,800.00 → due 9,600.00,
 * finance recorded 6,000.00, remaining 3,600.00), and دار الأناقة's October invoice of 1,240.00,
 * overdue and reminded, with a 500.00 transfer received without an invoice number. The business
 * records that should be the accruals' sources (installments, delivered orders) are not seeded yet,
 * so the stores' branches stand in for them. Idempotent: skipped once الريادة has an invoice.
 */
class BillingDemoSeeder extends Seeder
{
    public function run(): void
    {
        $riyada = Merchant::query()->where('trade_name', 'الريادة للإلكترونيات')->first();
        $anaqa = Merchant::query()->where('trade_name', 'دار الأناقة')->first();
        $finance = User::query()->holdingStaffRole([TayserRole::Finance])->first();

        if ($riyada === null || $anaqa === null || $finance === null || $riyada->tayserInvoices()->exists()) {
            return;
        }

        $realClock = Carbon::getTestNow();

        try {
            $this->replay($riyada, $anaqa, $finance);
        } finally {
            Carbon::setTestNow($realClock);
        }
    }

    private function replay(Merchant $riyada, Merchant $anaqa, User $finance): void
    {
        $this->accrue($anaqa, 'فرع بنغازي', SaleType::Installment, '9,506.67', '2026-10-15 10:00'); // share 1,240.00 at 15%
        $this->at('2026-11-01 00:20', fn () => IssueTayserInvoices::run());
        $this->accrue($riyada, 'فرع الظهرة', SaleType::Cash, '19,800.00', '2026-11-05 12:00'); // share 1,800.00
        $this->at('2026-11-08 08:10', fn () => RunShareDunning::run());
        $this->at('2026-11-20 11:00', fn () => RecordMerchantPayment::run($finance, $this->payment($anaqa, '500.00', null, 'JMH-TR-55790', '2026-11-20')));
        $this->accrue($riyada, 'فرع قرجي', SaleType::Installment, '46,800.00', '2026-11-28 09:00'); // share 7,800.00
        $this->at('2026-12-01 00:20', fn () => IssueTayserInvoices::run());

        $november = $riyada->tayserInvoices()->sole();
        $this->at('2026-12-03 10:00', fn () => RecordMerchantPayment::run($finance, $this->payment($riyada, '6,000.00', $november, 'JMH-TR-55812', '2026-12-03')));
    }

    private function accrue(Merchant $merchant, string $branch, SaleType $type, string $amount, string $at): void
    {
        $source = Branch::query()->whereBelongsTo($merchant)->where('name', $branch)->firstOrFail();

        $this->at($at, fn () => AccrueTayserShare::run(new ShareAccrualData($merchant, $source, $type, Lyd::of($amount), $merchant->rate_bps, self::tripoli($at))));
    }

    private function payment(Merchant $merchant, string $amount, ?TayserInvoice $invoice, string $reference, string $paidOn): MerchantPaymentDetails
    {
        return new MerchantPaymentDetails($merchant, Lyd::of($amount), PaymentMethod::Transfer, self::tripoli($paidOn), $reference, $invoice);
    }

    /**
     * Runs a step at a fixed Tripoli time, so the demo always shows the same dates.
     */
    private function at(string $tripoliTime, callable $step): void
    {
        Carbon::setTestNow(self::tripoli($tripoliTime));
        $step();
    }

    private static function tripoli(string $time): CarbonImmutable
    {
        return CarbonImmutable::parse($time, 'Africa/Tripoli');
    }
}
