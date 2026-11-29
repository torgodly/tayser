<?php

declare(strict_types=1);

namespace App\Data\LimitIncrease;

use App\Enums\LimitIncrease\LimitIncreaseStage;
use App\Enums\LimitIncrease\MerchantOutcome;
use App\Models\Contracts\LimitIncreaseSource;
use App\Models\LimitIncreaseRequest;
use App\States\LimitIncrease\AwaitingCustomer;
use App\States\LimitIncrease\CustomerRejected;
use App\States\LimitIncrease\Expired;
use App\States\LimitIncrease\Rejected;
use App\Support\LimitIncrease\LimitIncreaseTimeline;
use App\Support\Phone\LibyanPhone;

/**
 * A request as the store sees it (MW-8.0 rows, MW-8.2 details): the increase asked and granted,
 * never the customer's limit, ratio or salary (MW8), and a generic outcome instead of the bank's
 * reason, with the earliest date for a new request (GS4-07). The timeline is filled for details.
 */
final readonly class MerchantLimitIncreaseView
{
    /**
     * @param  list<array{step: string, state: string, at: string|null}>|null  $timeline
     */
    public function __construct(public LimitIncreaseRequest $request, public ?array $timeline = null) {}

    public static function row(LimitIncreaseRequest $request): self
    {
        return new self($request);
    }

    public static function details(LimitIncreaseRequest $request): self
    {
        return new self($request, LimitIncreaseTimeline::for($request, showsBankSteps: false));
    }

    public function outcome(): ?MerchantOutcome
    {
        $status = $this->request->status;

        return match (true) {
            $status instanceof CustomerRejected => MerchantOutcome::CustomerDeclined,
            $status instanceof Rejected => MerchantOutcome::BankDeclined,
            $status instanceof Expired => $this->request->expired_stage === LimitIncreaseStage::Bank ? MerchantOutcome::BankDidNotAnswer : MerchantOutcome::CustomerDidNotAnswer,
            default => null,
        };
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $request = $this->request;
        $awaitingCustomer = $request->status instanceof AwaitingCustomer;
        $source = $request->source;

        return [
            'public_id' => $request->public_id,
            'reference' => $request->reference,
            'status' => $request->status->getValue(),
            'status_label' => $request->status->label(),
            'customer' => ['name' => $request->customer->name, 'phone' => LibyanPhone::mask($request->customer->phone)],
            'branch' => $request->branch?->name,
            'requested_by' => $request->requestedBy->name,
            'requested_amount' => $request->requested_amount,
            'approved_amount' => $request->approved_amount,
            'shortfall_amount' => $request->shortfall_amount,
            'reason' => $request->reason->value,
            'reason_label' => $request->reason->label(),
            'reason_note' => $request->reason_note,
            'source_reference' => $source instanceof LimitIncreaseSource ? $source->limitIncreaseReference() : null,
            'customer_deadline_at' => $awaitingCustomer ? $request->customer_deadline_at->toIso8601String() : null,
            'next_reminder_at' => $awaitingCustomer ? $request->nextReminderAt()->toIso8601String() : null,
            'outcome' => $this->outcome()?->value,
            'outcome_label' => $this->outcome()?->label(),
            'next_allowed_at' => $request->next_allowed_at?->toIso8601String(),
            'created_at' => $request->created_at->toIso8601String(),
            'closed_at' => $request->closed_at?->toIso8601String(),
            'timeline' => $this->timeline,
        ];
    }
}
