<?php

declare(strict_types=1);

namespace App\Actions\Transfers;

use App\Enums\Organizations\BankIntegrationMode;
use App\Enums\Organizations\BankStatus;
use App\Exceptions\Deductions\CollectionRefused;
use App\Models\Bank;
use App\Models\MerchantTransfer;
use App\States\Transfers\MerchantTransferStatus\Late;
use App\States\Transfers\MerchantTransferStatus\Scheduled;
use App\Support\Deductions\DeductionCalendar;
use Illuminate\Console\Command;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The monthly transfer day (Changelog 3.2: the 1st, for the previous month's deductions), run
 * daily in Tripoli time. From each active bank's transfer day it prepares the month's transfers
 * (paused ones with their reason); an API bank pays the ready ones itself. Any ready transfer
 * whose day has passed is marked late (MW-6.3 «تحويل متأخر»). A re-run pays nothing twice.
 */
class RunTransferDay
{
    use AsAction;

    public string $commandSignature = 'transfers:run-transfer-day';

    public string $commandDescription = 'Prepare and pay the monthly merchant transfers that are due, in Tripoli time.';

    /**
     * @return int the transfers paid on this run
     */
    public function handle(): int
    {
        $today = DeductionCalendar::today();
        $previous = DeductionCalendar::monthOf(now())->subMonthNoOverflow();
        $paid = 0;

        foreach (Bank::query()->where('status', BankStatus::Active)->orderBy('id')->get() as $bank) {
            if ($today->lessThan(DeductionCalendar::transferDate($bank, $previous))) {
                continue;
            }

            foreach (PrepareMerchantTransfers::run($bank, $previous) as $transfer) {
                $paid += $bank->integration_mode === BankIntegrationMode::Api ? $this->pay($transfer) : 0;
            }
        }

        $this->markLate($today->toDateString());

        return $paid;
    }

    private function pay(MerchantTransfer $transfer): int
    {
        if (! $transfer->status->isExecutable()) {
            return 0;
        }

        try {
            return ExecuteMerchantTransfer::run(null, $transfer)->status->isExecutable() ? 0 : 1;
        } catch (CollectionRefused) {
            return 0;
        }
    }

    private function markLate(string $today): void
    {
        MerchantTransfer::query()->whereState('status', Scheduled::class)->whereDate('scheduled_on', '<', $today)
            ->lazyById(200)->each(fn (MerchantTransfer $transfer) => $transfer->status->transitionTo(Late::class));
    }

    public function asCommand(Command $command): void
    {
        $command->info("Paid {$this->handle()} merchant transfer(s).");
    }
}
