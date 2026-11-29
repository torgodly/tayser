<?php

declare(strict_types=1);

namespace App\Actions\LimitIncrease;

use App\Actions\Customers\NotifyCustomer;
use App\Data\LimitIncrease\LimitIncreaseSubmission;
use App\Enums\Governance\AuditEvent;
use App\Enums\LimitIncrease\LimitIncreaseMessage;
use App\Enums\LimitIncrease\LimitIncreaseRefusalReason;
use App\Enums\Organizations\BankLimitPolicy;
use App\Enums\Organizations\BankStatus;
use App\Exceptions\LimitIncrease\LimitIncreaseRefused;
use App\Models\Customer;
use App\Models\LimitIncreaseRequest;
use App\Models\Merchant;
use App\Models\User;
use App\Support\LimitIncrease\LimitIncreaseAudit;
use App\Support\Money\Lyd;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * A merchant asks to raise one customer's monthly limit (MW-8.1, GS4-04). Only an active customer
 * of an active partner bank who may buy qualifies; the refusal stays generic (MW-8.3). One open
 * request per store and customer, and none for 30 days after the bank rejected one. The customer
 * is texted to consent within 48 hours; nothing reaches the bank before that.
 */
class RequestLimitIncrease
{
    use AsAction;

    public const int MAX_INCREASE_DIRHAM = 100_000_000;

    public function handle(User $actor, LimitIncreaseSubmission $submission): LimitIncreaseRequest
    {
        Gate::forUser($actor)->authorize('create', LimitIncreaseRequest::class);
        $merchant = $actor->organization instanceof Merchant ? $actor->organization : throw new AuthorizationException;

        $this->ensureValid($merchant, $submission);
        $customer = $submission->customer;
        $this->ensureEligible($customer);
        $this->ensureNotBlocked($merchant, $customer);

        try {
            return DB::transaction(fn (): LimitIncreaseRequest => $this->create($actor, $merchant, $submission));
        } catch (UniqueConstraintViolationException) {
            throw $this->alreadyOpen($merchant, $customer);
        }
    }

    private function ensureValid(Merchant $merchant, LimitIncreaseSubmission $submission): void
    {
        if (! $this->isValidAmount($submission->requestedIncrease) || ($submission->shortfall !== null && ! $this->isValidAmount($submission->shortfall))) {
            throw new LimitIncreaseRefused(LimitIncreaseRefusalReason::InvalidAmount);
        }

        if ($submission->reason->requiresNote() && $submission->note() === null) {
            throw new LimitIncreaseRefused(LimitIncreaseRefusalReason::NoteRequired);
        }

        $source = $submission->source;

        if ($source !== null && ($source->limitIncreaseMerchantId() !== $merchant->id || ! $source->isForCustomer($submission->customer))) {
            throw new LimitIncreaseRefused(LimitIncreaseRefusalReason::SourceMismatch);
        }
    }

    private function isValidAmount(Lyd $amount): bool
    {
        return $amount->dirham() > 0 && $amount->dirham() % 10 === 0 && $amount->dirham() <= self::MAX_INCREASE_DIRHAM;
    }

    /**
     * Suspended, frozen, salary moved, purchases blocked, no bank salary, or a bank that is not an
     * active partner with a ratio policy: all refused with the same generic reason (MW-8.3).
     */
    private function ensureEligible(Customer $customer): void
    {
        $bank = $customer->bank;
        $eligible = $customer->canPurchase()
            && $customer->salary_transferred_at === null
            && $customer->bank_salary_amount !== null
            && $bank !== null
            && $bank->status === BankStatus::Active
            && $bank->limit_policy !== BankLimitPolicy::None;

        if (! $eligible) {
            throw new LimitIncreaseRefused(LimitIncreaseRefusalReason::CustomerNotEligible);
        }
    }

    private function ensureNotBlocked(Merchant $merchant, Customer $customer): void
    {
        $history = $merchant->limitIncreaseRequests()->whereBelongsTo($customer);

        if ((clone $history)->open()->exists()) {
            throw $this->alreadyOpen($merchant, $customer);
        }

        $blockedUntil = (clone $history)->where('next_allowed_at', '>', now())->max('next_allowed_at');

        if ($blockedUntil !== null) {
            throw new LimitIncreaseRefused(LimitIncreaseRefusalReason::RecentlyRejected, availableAt: Carbon::parse((string) $blockedUntil));
        }
    }

    private function alreadyOpen(Merchant $merchant, Customer $customer): LimitIncreaseRefused
    {
        $open = $merchant->limitIncreaseRequests()->whereBelongsTo($customer)->open()->value('public_id');

        return new LimitIncreaseRefused(LimitIncreaseRefusalReason::RequestAlreadyOpen, is_string($open) ? $open : null);
    }

    private function create(User $actor, Merchant $merchant, LimitIncreaseSubmission $submission): LimitIncreaseRequest
    {
        $request = new LimitIncreaseRequest([
            'reference' => 'TMP-'.Str::random(12),
            'requested_amount' => $submission->requestedIncrease->dirham(),
            'shortfall_amount' => $submission->shortfall?->dirham(),
            'reason' => $submission->reason,
            'reason_note' => $submission->reason->requiresNote() ? $submission->note() : null,
            'customer_deadline_at' => now()->addHours(LimitIncreaseRequest::CUSTOMER_HOURS),
        ]);
        $request->merchant()->associate($merchant);
        $request->branch()->associate($actor->branch_id);
        $request->customer()->associate($submission->customer);
        $request->bank()->associate($submission->customer->bank);
        $request->requestedBy()->associate($actor);
        $request->source()->associate($submission->source)->save();
        $request->forceFill(['reference' => sprintf('LR-%s-%04d', now('Africa/Tripoli')->format('Y'), $request->id)])->save();

        LimitIncreaseAudit::record(AuditEvent::LimitIncreaseRequested, $actor, $request, $merchant, 'none', $request->reason_note, [
            'requested_amount' => $request->requested_amount,
            'reason' => $request->reason->value,
        ]);
        NotifyCustomer::run($submission->customer, LimitIncreaseMessage::ConsentRequested, [
            'store' => $merchant->displayName(),
            'increase' => $submission->requestedIncrease->format(),
        ]);

        return $request;
    }
}
