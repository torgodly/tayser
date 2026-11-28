<?php

declare(strict_types=1);

namespace App\States\Activation;

use App\Models\ActivationRequest;
use Spatie\ModelStates\State;
use Spatie\ModelStates\StateConfig;

/**
 * An activation request (docs/spec/bank-web.md B-2): submitted by the customer, claimed by an
 * officer, possibly waiting for a document or for the customer to accept the bank's salary, and
 * finally activated or rejected. A manager-approved reopen sends a rejection back to review.
 *
 * @extends State<ActivationRequest>
 */
abstract class ActivationStatus extends State
{
    public static function config(): StateConfig
    {
        return parent::config()
            ->default(Submitted::class)
            ->allowTransition(Submitted::class, UnderReview::class)
            ->allowTransition(UnderReview::class, AwaitingDocument::class)
            ->allowTransition(UnderReview::class, AwaitingCustomer::class)
            ->allowTransition([UnderReview::class, AwaitingCustomer::class], Activated::class)
            ->allowTransition(UnderReview::class, Rejected::class)
            ->allowTransition([AwaitingDocument::class, AwaitingCustomer::class, Rejected::class], UnderReview::class);
    }

    public function label(): string
    {
        return __('activation.enums.activation_status.'.$this->getValue());
    }

    /**
     * Still waiting for an outcome; a customer has at most one open request.
     */
    public function isOpen(): bool
    {
        return ! $this instanceof Activated && ! $this instanceof Rejected;
    }

    /**
     * The 24-hour decision clock stops while the customer has the next step (B2-10).
     */
    public function pausesDeadline(): bool
    {
        return $this instanceof AwaitingDocument || $this instanceof AwaitingCustomer;
    }

    /**
     * @return list<string>
     */
    public static function openValues(): array
    {
        return [Submitted::$name, UnderReview::$name, AwaitingDocument::$name, AwaitingCustomer::$name];
    }
}
