<?php

declare(strict_types=1);

namespace App\Exceptions\Fulfilment;

use App\Enums\Fulfilment\FulfilmentRefusalReason;
use App\Exceptions\DomainRefusal;

/**
 * An expected Fulfilment refusal, named by its reason. `details` carries safe specifics for the
 * client: attempts left on a wrong code, when a lock ends, or the branch a code belongs to.
 */
final class FulfilmentRefusal extends DomainRefusal
{
    /**
     * @param  array<string, int|string>  $details
     */
    public function __construct(public readonly FulfilmentRefusalReason $reason, public readonly array $details = [])
    {
        parent::__construct($reason->value);
    }

    public function userMessage(): string
    {
        return (string) __("fulfilment.refusals.{$this->reason->value}", $this->details);
    }

    public function field(): string
    {
        return $this->reason->field();
    }
}
