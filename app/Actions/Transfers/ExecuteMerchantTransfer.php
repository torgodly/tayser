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
use App\Models\AccountChangeRequest;
use App\Models\Merchant;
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
 *
 * Like the auto-debit (wave 3 M2): the payment is claimed in its own transaction, the bank is
 * called outside any transaction with the transfer reference as the idempotency key, and the answer
 * is recorded in a new transaction. A crash in between leaves the claim; the retry replays the same
 * key into the claimed account, and the bank answers the first payment instead of paying twice.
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
        [$claimed, $account] = $this->claim($transfer);

        try {
            $reference = $this->gateways->for($claimed->bank)->pay($claimed, $account, $claimed->reference());
        } catch (BankIntegrationDown) {
            return $this->failed($claimed);
        }

        return $this->record($actor, $claimed, $account, $reference);
    }

    /**
     * Locks the store's account changes (merchant row, then its change requests, the onboarding
     * lock order) before reading the payable account, so a change confirmed meanwhile pauses the
     * transfer instead of racing it (wave 3 L4), then the transfer itself.
     *
     * @return array{MerchantTransfer, TransferAccount}
     */
    private function claim(MerchantTransfer $transfer): array
    {
        return DB::transaction(function () use ($transfer): array {
            $merchant = Merchant::query()->lockForUpdate()->findOrFail($transfer->merchant_id);
            AccountChangeRequest::query()->whereBelongsTo($merchant)->orderBy('id')->lockForUpdate()->get();
            $locked = $this->lock($transfer);

            if ($locked->status instanceof Paused) {
                throw new CollectionRefused(CollectionRefusalReason::TransferPaused, ['reason' => (string) $locked->paused_reason?->label()]);
            }

            if (! $locked->status->isExecutable() || $locked->installment_count === 0) {
                throw new CollectionRefused(CollectionRefusalReason::WrongStep);
            }

            $payable = $this->paused->payableAccount($merchant) ?? throw new CollectionRefused(CollectionRefusalReason::TransferPaused, ['reason' => '']);
            $account = $locked->payment_attempted_at !== null ? ($locked->transferAccount()->with('bank')->first() ?? $payable) : $payable;
            $locked->forceFill(['payment_attempted_at' => $locked->payment_attempted_at ?? now()])->transferAccount()->associate($account)->save();

            return [$locked, $account];
        });
    }

    private function lock(MerchantTransfer $transfer): MerchantTransfer
    {
        return MerchantTransfer::query()->with(['merchant', 'bank'])->lockForUpdate()->findOrFail($transfer->id);
    }

    private function failed(MerchantTransfer $transfer): MerchantTransfer
    {
        return DB::transaction(function () use ($transfer): MerchantTransfer {
            $locked = $this->lock($transfer);

            if ($locked->status->isExecutable() && ! $locked->status instanceof Failed) {
                $locked->forceFill(['failure_reason' => 'payments_system_unavailable']);
                $locked->status->transitionTo(Failed::class);
            }

            return $locked;
        });
    }

    private function record(?User $actor, MerchantTransfer $transfer, TransferAccount $account, ?string $reference): MerchantTransfer
    {
        return DB::transaction(function () use ($actor, $transfer, $account, $reference): MerchantTransfer {
            $locked = $this->lock($transfer);

            if (! $locked->status->isExecutable()) {
                return $locked; // another run recorded the same payment first
            }

            $locked->forceFill(['sent_at' => now(), 'failure_reason' => null])->transferAccount()->associate($account);
            $locked->executedBy()->associate($actor);
            $locked->status->transitionTo(Sent::class);

            RecordAuditEntry::run(new AuditRecord(
                event: AuditEvent::MerchantTransferExecuted,
                actor: $actor,
                organization: $locked->bank,
                subject: $locked,
                after: ['reference' => $locked->reference(), 'amount' => $locked->amount, 'account' => $account->public_id],
            ));

            return $reference === null ? $locked : MerchantTransferSettlement::receive($locked, $reference, $actor);
        });
    }
}
