<?php

declare(strict_types=1);

namespace App\Exceptions\Deductions;

use App\Enums\Deductions\CollectionRefusalReason;
use App\Exceptions\DomainRefusal;

/**
 * An expected refusal in the Plans, Deductions or merchant-transfer flows, named by its reason.
 * `details` carries safe counts for the client, e.g. what still blocks the month close (B-5.4).
 */
final class CollectionRefused extends DomainRefusal
{
    /**
     * @param  array<string, string|int>  $details
     */
    public function __construct(public readonly CollectionRefusalReason $reason, public readonly array $details = [])
    {
        parent::__construct($reason->value);
    }

    public function userMessage(): string
    {
        return $this->reason->message(array_map(fn (string|int $value): string => (string) $value, $this->details));
    }

    public function field(): string
    {
        return 'collection';
    }
}
