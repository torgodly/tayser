<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Actions\Billing\IssueTayserInvoice;
use App\Actions\Billing\IssueTayserInvoices;
use App\Actions\Billing\RecordMerchantPayment;
use App\Actions\Billing\RunShareDunning;
use App\Actions\Catalog\SetBranchStock;
use App\Data\Billing\MerchantPaymentDetails;
use App\Enums\Billing\PaymentMethod;
use App\Enums\Identity\MerchantRole;
use App\Enums\Identity\TayserRole;
use App\Enums\Orders\PaymentType;
use App\Models\Branch;
use App\Models\BranchStock;
use App\Models\Merchant;
use App\Models\TayserInvoice;
use App\Models\User;
use App\States\Transfers\MerchantTransferStatus\Received;
use App\Support\Money\Lyd;
use Database\Seeders\Concerns\PlacesDemoOrders;
use Database\Seeders\Concerns\ReplaysOnFixedClock;
use Illuminate\Database\Seeder;

/**
 * Tayser share billing replayed through the real actions on a fixed clock, all in months that have
 * closed by the time the demo is seeded, from genuine sources only. الريادة's October 2026 is the
 * worked example of rules.md §5: the installments CollectionDemoSeeder's September deductions
 * transferred on 1 October (46,800.00 → 7,800.00) and five «سامسونج A55» sold for cash at فرع الظهرة
 * on 5 October (19,800.00 → 1,800.00) make INV-TS-2026-10-0001 of 9,600.00; finance recorded
 * 6,000.00, remaining 3,600.00. دار الأناقة's September invoice of 1,200.00 (eight watches sold for
 * cash, 17,200.00) is overdue and reminded, with a 500.00 transfer received without an invoice
 * number. Then, at the real clock, the running month's upcoming invoices are prepared (the October
 * deductions transferred on 1 November and the fulfilment demo's cash sales). Runs after
 * CollectionDemoSeeder's replay; idempotent: skipped once الريادة has an invoice.
 */
class BillingDemoSeeder extends Seeder
{
    use PlacesDemoOrders, ReplaysOnFixedClock;

    public function run(): void
    {
        $riyada = Merchant::query()->where('trade_name', 'الريادة للإلكترونيات')->first();
        $anaqa = Merchant::query()->where('trade_name', 'دار الأناقة')->first();
        $finance = User::query()->holdingStaffRole([TayserRole::Finance])->first();

        if ($riyada === null || $anaqa === null || $finance === null || $riyada->tayserInvoices()->exists()
            || ! $this->hasReached(CollectionDemoSeeder::LAST_STEP) || ! $riyada->merchantTransfers()->whereState('status', Received::class)->exists()) {
            return;
        }

        $this->replayed(fn () => $this->replay($riyada, $anaqa, $finance));

        IssueTayserInvoices::run();
    }

    private function replay(Merchant $riyada, Merchant $anaqa, User $finance): void
    {
        $this->at('2026-09-15 10:00');
        $this->sellForCash($anaqa, 'فرع بنغازي', 'ساعة كاسيو إديفيس', [0], 8); // share 1,200.00 at 15%
        $this->at('2026-10-01 00:20');
        IssueTayserInvoice::run($anaqa, self::tripoli('2026-09-01'));
        $this->at('2026-10-03 09:00');
        $this->restock($riyada, 'فرع الظهرة', 'سامسونج Galaxy A55', 5);
        $this->at('2026-10-05 12:00');
        $this->sellForCash($riyada, 'فرع الظهرة', 'سامسونج Galaxy A55', [1, 2, 3, 4, 5]); // 5 × 3,960.00, share 1,800.00
        $this->at('2026-10-08 08:10');
        RunShareDunning::run();
        $this->at('2026-10-20 11:00');
        RecordMerchantPayment::run($finance, $this->payment($anaqa, '500.00', null, 'JMH-TR-55790', '2026-10-20'));
        $this->at('2026-11-01 00:20');
        IssueTayserInvoice::run($riyada, self::tripoli('2026-10-01'));

        $october = $riyada->tayserInvoices()->whereDate('period_start', '2026-10-01')->sole();
        $this->at('2026-11-03 10:00');
        RecordMerchantPayment::run($finance, $this->payment($riyada, '6,000.00', $october, 'JMH-TR-55812', '2026-11-03'));
    }

    /**
     * Cash pickups by CollectionDemoSeeder's buyers, handed over at the branch: each delivery
     * accrues the cash share (Fulfilment's AccrueCashShareOnDelivery).
     *
     * @param  list<int>  $buyers
     */
    private function sellForCash(Merchant $merchant, string $branchName, string $product, array $buyers, int $quantity = 1): void
    {
        $owner = $this->owner($merchant);
        $branch = Branch::query()->whereBelongsTo($merchant)->where('name', $branchName)->firstOrFail();

        $this->withCashSwitchOn(function () use ($owner, $branch, $product, $buyers, $quantity): void {
            foreach ($buyers as $buyer) {
                $this->handOverPickup($owner, $branch, $this->order(CollectionDemoSeeder::buyer($buyer), $branch, [$product], paymentType: PaymentType::Cash, quantity: $quantity));
            }
        });
    }

    private function restock(Merchant $merchant, string $branchName, string $product, int $received): void
    {
        $branch = Branch::query()->whereBelongsTo($merchant)->where('name', $branchName)->firstOrFail();
        $variant = $this->variant($merchant, $product);
        $stock = BranchStock::query()->whereBelongsTo($variant, 'variant')->whereBelongsTo($branch)->firstOrFail();

        SetBranchStock::run($this->owner($merchant), $variant, $branch, $stock->quantity + $received);
    }

    private function owner(Merchant $merchant): User
    {
        return User::query()->whereMorphedTo('organization', $merchant)->holdingStaffRole([MerchantRole::Owner])->firstOrFail();
    }

    private function payment(Merchant $merchant, string $amount, ?TayserInvoice $invoice, string $reference, string $paidOn): MerchantPaymentDetails
    {
        return new MerchantPaymentDetails($merchant, Lyd::of($amount), PaymentMethod::Transfer, self::tripoli($paidOn), $reference, $invoice);
    }
}
