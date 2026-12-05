<?php

declare(strict_types=1);

namespace App\States\Replacements\ReplacementStatus;

use App\Models\ReplacementRequest;
use Spatie\ModelStates\Attributes\AllowTransition;
use Spatie\ModelStates\Attributes\DefaultState;
use Spatie\ModelStates\State;

/**
 * A replacement request (docs/domain.md §4, GS10, ADR 0006 Replacements). A request inside the 7 days starts new, a
 * later one out of the window; the store answers within 2 business days (else it is escalated to Tayser). Accepted
 * for inspection, the product reaches the branch and is inspected; then a replacement is reserved and handed over by
 * code, or there is none in stock yet, or the store refuses with a reason. A refusal can be disputed by the customer;
 * Tayser arbitrates disputed and escalated requests, and its decision is final.
 *
 * @extends State<ReplacementRequest>
 */
#[DefaultState(NewRequest::class)]
#[AllowTransition(NewRequest::class, AcceptedForInspection::class)]
#[AllowTransition(NewRequest::class, Rejected::class)]
#[AllowTransition(NewRequest::class, Escalated::class)]
#[AllowTransition(OutOfWindow::class, AcceptedForInspection::class)]
#[AllowTransition(OutOfWindow::class, Rejected::class)]
#[AllowTransition(OutOfWindow::class, Escalated::class)]
#[AllowTransition(AcceptedForInspection::class, Inspecting::class)]
#[AllowTransition(AcceptedForInspection::class, ReplacementReady::class)]
#[AllowTransition(AcceptedForInspection::class, NoReplacement::class)]
#[AllowTransition(AcceptedForInspection::class, Rejected::class)]
#[AllowTransition(Inspecting::class, ReplacementReady::class)]
#[AllowTransition(Inspecting::class, NoReplacement::class)]
#[AllowTransition(Inspecting::class, Rejected::class)]
#[AllowTransition(NoReplacement::class, ReplacementReady::class)]
#[AllowTransition(ReplacementReady::class, Replaced::class)]
#[AllowTransition(Rejected::class, Disputed::class)]
#[AllowTransition(Disputed::class, Inspecting::class)]
#[AllowTransition(Disputed::class, Rejected::class)]
#[AllowTransition(Escalated::class, AcceptedForInspection::class)]
#[AllowTransition(Escalated::class, Rejected::class)]
abstract class ReplacementStatus extends State
{
    public function label(?string $locale = null): string
    {
        return (string) __('replacements.enums.replacement_status.'.static::getMorphClass(), [], $locale);
    }

    /**
     * Waiting for the store's first answer (the 2-business-day clock runs).
     */
    public function awaitsReply(): bool
    {
        return $this instanceof NewRequest || $this instanceof OutOfWindow;
    }

    /**
     * Accepted and not settled yet: the product is with the store or on its way (MW-5.0 «قيد الفحص»).
     */
    public function inInspection(): bool
    {
        return $this instanceof AcceptedForInspection || $this instanceof Inspecting
            || $this instanceof ReplacementReady || $this instanceof NoReplacement;
    }

    /**
     * With Tayser's support: the store only reads it.
     */
    public function withTayser(): bool
    {
        return $this instanceof Disputed || $this instanceof Escalated;
    }
}
