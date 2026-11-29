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
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * The simulated API driver (ADR 0001 §9) for tests and local use, until a bank's live API is
 * integrated: every installment is deducted unless a failure was scripted for it, transfers are
 * paid at once with a reference (once per idempotency key), and the link can be taken down to
 * simulate an outage (GS7-05).
 * Bound as a singleton so a test can script it.
 */
final class SimulatedApiBankGateway implements BankGateway
{
    private bool $down = false;

    /** @var array<string, DeductionFailureReason> */
    private array $failures = [];

    /** @var array<string, string> the reference paid under each idempotency key */
    private array $payments = [];

    /** @var array<string, int> how many times each key was actually paid */
    private array $paidCounts = [];

    private bool $crashAfterNextPayment = false;

    /** @var list<array{key: string, transaction_level: int}> every payment call, for tests */
    private array $payCalls = [];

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

    /**
     * The next payment goes through at the bank, but the answer never reaches Tayser: a crash
     * between paying and recording.
     */
    public function crashAfterNextPayment(): void
    {
        $this->crashAfterNextPayment = true;
    }

    /**
     * @return list<array{key: string, transaction_level: int}>
     */
    public function payCalls(): array
    {
        return $this->payCalls;
    }

    public function timesPaid(string $idempotencyKey): int
    {
        return $this->paidCounts[$idempotencyKey] ?? 0;
    }

    /**
     * Pays a key once; a replayed key answers the first payment's reference (wave 3 M2).
     */
    public function pay(MerchantTransfer $transfer, TransferAccount $account, string $idempotencyKey): string
    {
        $this->payCalls[] = ['key' => $idempotencyKey, 'transaction_level' => DB::transactionLevel()];
        $this->ensureUp();

        if (! isset($this->payments[$idempotencyKey])) {
            $this->payments[$idempotencyKey] = 'API-'.$transfer->reference();
            $this->paidCounts[$idempotencyKey] = 1;
        }

        if ($this->crashAfterNextPayment) {
            $this->crashAfterNextPayment = false;

            throw new RuntimeException('The simulated process died after the bank paid.');
        }

        return $this->payments[$idempotencyKey];
    }

    private function ensureUp(): void
    {
        if ($this->down) {
            throw new BankIntegrationDown('The simulated bank API is down.');
        }
    }
}
