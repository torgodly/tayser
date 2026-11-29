<?php

declare(strict_types=1);

namespace App\Support\Governance\Handlers;

use App\Actions\Ledger\PostLedgerAdjustment;
use App\Data\Ledger\JournalEntryData;
use App\Data\Ledger\LedgerAdjustmentChange;
use App\Enums\Governance\ApprovalAbility;
use App\Enums\Identity\Permissions\AdminPermission;
use App\Enums\Identity\Permissions\BankPermission;
use App\Enums\Identity\Portal;
use App\Enums\Ledger\LedgerEventType;
use App\Exceptions\Ledger\AccountNotInBook;
use App\Exceptions\Ledger\AdjustmentEntryNotFound;
use App\Exceptions\Ledger\EntryAlreadyReversed;
use App\Exceptions\Ledger\ReversalCannotBeReversed;
use App\Exceptions\Ledger\UnbalancedJournalEntry;
use App\Models\ApprovalRequest;
use App\Models\Bank;
use App\Models\LedgerAdjustment;
use App\Models\Merchant;
use App\Models\TayserOrganization;
use App\Models\User;
use App\Support\Governance\ApprovalHandler;
use App\Support\Governance\ApprovalPayload;
use BackedEnum;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

/**
 * Manual ledger adjustment (ADR 0003 §1, bank-web.md §1.3): proposed and decided inside the book's
 * own organization. Bank: collection officer proposes, manager approves. Tayser: finance proposes,
 * the general manager approves. Merchant books take automatic entries only (rules.md R8.1).
 */
final readonly class LedgerAdjustmentHandler implements ApprovalHandler
{
    use IgnoresClosedProposals;

    public function payloadFrom(array $stored): ApprovalPayload
    {
        return LedgerAdjustmentChange::fromArray($stored);
    }

    public function authorize(ApprovalAbility $ability, User $actor, ?Model $subject, ApprovalPayload $payload): bool
    {
        if (! $subject instanceof LedgerAdjustment || $actor->organization_type !== $subject->book_type || $actor->organization_id !== $subject->book_id) {
            return false;
        }

        $permission = $this->permission($ability, $actor->portal());

        return $permission !== null && $actor->hasPermissionTo($permission);
    }

    public function approverOrganization(User $requester, ?Model $subject): Merchant|Bank|TayserOrganization
    {
        return $this->adjustment($subject)->book;
    }

    public function currentValues(ApprovalPayload $payload, ?Model $subject): array
    {
        return [];
    }

    public function validate(ApprovalPayload $payload, ?Model $subject): void
    {
        $change = $this->change($payload);
        $adjustment = $this->adjustment($subject);

        if ($change->reversesEntry !== null) {
            $this->validateReversal($change, $adjustment);

            return;
        }

        $lines = $change->journalLines() ?? throw new AccountNotInBook;
        $entry = new JournalEntryData($adjustment->book, LedgerEventType::ManualAdjustment, $adjustment, $lines, $change->memo, CarbonImmutable::now());

        if (! $entry->isBalanced()) {
            throw new UnbalancedJournalEntry;
        }

        foreach ($lines as $line) {
            if ($line->account->bookType() !== $adjustment->book->organizationType()) {
                throw new AccountNotInBook;
            }
        }
    }

    public function apply(ApprovalRequest $request, User $approver): void
    {
        PostLedgerAdjustment::run($this->adjustment($request->subject), $this->change($request->proposedChange()), $approver, $request->reason);
    }

    private function validateReversal(LedgerAdjustmentChange $change, LedgerAdjustment $adjustment): void
    {
        $entry = $adjustment->book->journalEntries()->where('public_id', $change->reversesEntry)->withExists('reversal')->first();

        if ($entry === null || $change->lines !== []) {
            throw new AdjustmentEntryNotFound;
        }

        if ($entry->reversal_of_id !== null) {
            throw new ReversalCannotBeReversed;
        }

        if ((bool) $entry->getAttribute('reversal_exists')) {
            throw new EntryAlreadyReversed;
        }
    }

    private function permission(ApprovalAbility $ability, Portal $portal): ?BackedEnum
    {
        return match ([$portal, $ability]) {
            [Portal::Bank, ApprovalAbility::Request] => BankPermission::AccountingAdjust,
            [Portal::Bank, ApprovalAbility::Decide] => BankPermission::AccountingApproveAdjustment,
            [Portal::Admin, ApprovalAbility::Request] => AdminPermission::LedgerAdjust,
            [Portal::Admin, ApprovalAbility::Decide] => AdminPermission::LedgerAdjustmentApprove,
            default => null,
        };
    }

    private function adjustment(?Model $subject): LedgerAdjustment
    {
        return $subject instanceof LedgerAdjustment ? $subject : throw new InvalidArgumentException('Expected a ledger adjustment.');
    }

    private function change(ApprovalPayload $payload): LedgerAdjustmentChange
    {
        return $payload instanceof LedgerAdjustmentChange ? $payload : throw new InvalidArgumentException('Expected a ledger adjustment change.');
    }
}
