<?php

declare(strict_types=1);

namespace App\Support\Deductions;

use App\Contracts\Deductions\BankGateway;
use App\Data\Deductions\DeductionSubmission;
use App\Data\Deductions\ReportedDeduction;
use App\Enums\Deductions\DeductionFailureReason;
use App\Exceptions\Deductions\BankIntegrationDown;
use App\Models\DeductionAttempt;
use App\Models\DeductionBatch;
use App\Models\MerchantTransfer;
use App\Models\TransferAccount;

/**
 * The simulated API driver (ADR 0001 §9) for tests and local use, until a bank's live API is
 * integrated: every installment is deducted unless a failure was scripted for it, transfers are
 * paid at once with a reference, and the link can be taken down to simulate an outage (GS7-05).
 * Bound as a singleton so a test can script it.
 */
final class SimulatedApiBankGateway implements BankGateway
{
    private bool $down = false;

    /** @var array<string, DeductionFailureReason> */
    private array $failures = [];

    public function goDown(): void
    {
        $this->down = true;
    }

    public function comeBack(): void
    {
        $this->down = false;
    }

    public function failNext(string $installmentReference, DeductionFailureReason $reason = DeductionFailureReason::InsufficientBalance): void
    {
        $this->failures[$installmentReference] = $reason;
    }

    public function submit(DeductionBatch $batch): DeductionSubmission
    {
        $this->ensureUp();

        $results = $batch->attempts()->with('installment')->get()->map(function (DeductionAttempt $attempt): ReportedDeduction {
            $reference = $attempt->installment->reference;
            $reason = $this->failures[$reference] ?? null;
            unset($this->failures[$reference]);

            return $reason === null ? ReportedDeduction::success($reference) : ReportedDeduction::failure($reference, $reason);
        });

        return new DeductionSubmission(results: array_values($results->all()));
    }

    public function pay(MerchantTransfer $transfer, TransferAccount $account): string
    {
        $this->ensureUp();

        return 'API-'.$transfer->reference();
    }

    private function ensureUp(): void
    {
        if ($this->down) {
            throw new BankIntegrationDown('The simulated bank API is down.');
        }
    }
}
