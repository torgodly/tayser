<?php

declare(strict_types=1);

namespace App\Actions\Transfers;

use App\Actions\Governance\RecordAuditEntry;
use App\Contracts\Transfers\MerchantTransfersPaused;
use App\Data\Governance\AuditRecord;
use App\Enums\Deductions\CollectionRefusalReason;
use App\Enums\Governance\AuditEvent;
use App\Exceptions\Deductions\BankIntegrationDown;
use App\Exceptions\Deductions\CollectionRefused;
use App\Models\MerchantTransfer;
use App\Models\TransferAccount;
use App\Models\User;
use App\States\Transfers\MerchantTransferStatus\Failed;
use App\States\Transfers\MerchantTransferStatus\Paused;
use App\States\Transfers\MerchantTransferStatus\Sent;
use App\Support\Deductions\BankGateways;
use App\Support\Transfers\MerchantTransferSettlement;
use App\Support\Transfers\TransferPause;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The bank pays a ready transfer into the store's confirmed account (B-6.1 «تنفيذ التحويل»), never
 * while it is paused (B6-03). An API bank pays at once and returns its reference; a manual bank's
 * officer pays it in the bank's own system and then confirms it with the reference. When the
 * payments system does not answer, nothing is paid and the transfer can be retried (B6-06). The
 * transfer-day job calls it without an actor for API banks.
 */
class ExecuteMerchantTransfer
{
    use AsAction;

    public function __construct(private readonly BankGateways $gateways, private readonly MerchantTransfersPaused $paused, private readonly TransferPause $pause) {}

    public function handle(?User $actor, MerchantTransfer $transfer): MerchantTransfer
    {
        if ($actor !== null) {
            Gate::forUser($actor)->authorize('execute', $transfer);
        }

        // The pause is refreshed in its own transaction, so a refusal below keeps it recorded.
        DB::transaction(fn (): MerchantTransfer => $this->pause->refresh($this->lock($transfer)));

        return DB::transaction(function () use ($actor, $transfer): MerchantTransfer {
            $locked = $this->lock($transfer);

            if ($locked->status instanceof Paused) {
                throw new CollectionRefused(CollectionRefusalReason::TransferPaused, ['reason' => (string) $locked->paused_reason?->label()]);
            }

            if (! $locked->status->isExecutable() || $locked->installment_count === 0) {
                throw new CollectionRefused(CollectionRefusalReason::WrongStep);
            }

            $account = $this->paused->payableAccount($locked->merchant) ?? throw new CollectionRefused(CollectionRefusalReason::TransferPaused, ['reason' => '']);

            return $this->pay($actor, $locked, $account);
        });
    }

    private function lock(MerchantTransfer $transfer): MerchantTransfer
    {
        return MerchantTransfer::query()->with(['merchant', 'bank'])->lockForUpdate()->findOrFail($transfer->id);
    }

    private function pay(?User $actor, MerchantTransfer $transfer, TransferAccount $account): MerchantTransfer
    {
        try {
            $reference = $this->gateways->for($transfer->bank)->pay($transfer, $account);
        } catch (BankIntegrationDown) {
            $transfer->forceFill(['failure_reason' => 'payments_system_unavailable']);
            $transfer->status->transitionTo(Failed::class);

            return $transfer;
        }

        $transfer->forceFill(['sent_at' => now(), 'failure_reason' => null])->transferAccount()->associate($account);
        $transfer->executedBy()->associate($actor);
        $transfer->status->transitionTo(Sent::class);

        RecordAuditEntry::run(new AuditRecord(
            event: AuditEvent::MerchantTransferExecuted,
            actor: $actor,
            organization: $transfer->bank,
            subject: $transfer,
            after: ['reference' => $transfer->reference(), 'amount' => $transfer->amount, 'account' => $account->public_id],
        ));

        return $reference === null ? $transfer : MerchantTransferSettlement::receive($transfer, $reference, $actor);
    }
}
