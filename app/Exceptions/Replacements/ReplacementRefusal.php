<?php

declare(strict_types=1);

namespace App\Exceptions\Replacements;

use App\Enums\Replacements\ReplacementRefusalReason;
use App\Exceptions\DomainRefusal;

/**
 * An expected Replacements refusal, named by its reason. `details` carries safe specifics for the client: the
 * attempts left on a wrong code, when a lock ends, the status a request is in.
 */
final class ReplacementRefusal extends DomainRefusal
{
    /**
     * @param  array<string, int|string>  $details
     */
    public function __construct(public readonly ReplacementRefusalReason $reason, public readonly array $details = [])
    {
        parent::__construct($reason->value);
    }

    public function userMessage(): string
    {
        return (string) __("replacements.refusals.{$this->reason->value}", $this->details);
    }

    public function field(): string
    {
        return $this->reason->field();
    }
}
