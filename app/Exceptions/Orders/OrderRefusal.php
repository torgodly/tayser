<?php

declare(strict_types=1);

namespace App\Exceptions\Orders;

use App\Enums\Orders\OrderRefusalReason;
use App\Exceptions\DomainRefusal;

/**
 * An expected Orders or Sales refusal, named by its reason. `details` carries safe specifics for
 * the client: the updated cart (GS3-05), the monthly difference and suggestions when over the
 * limit (GS3-02, never the available amount itself), or the hold explanation.
 */
final class OrderRefusal extends DomainRefusal
{
    /**
     * @param  array<string, mixed>  $details
     */
    public function __construct(public readonly OrderRefusalReason $reason, public readonly array $details = [])
    {
        parent::__construct($reason->value);
    }

    public function userMessage(): string
    {
        $replacements = array_filter($this->details, fn (mixed $value): bool => is_string($value) || is_int($value));

        return (string) __("orders.refusals.{$this->reason->value}", $replacements);
    }

    public function field(): string
    {
        return $this->reason->field();
    }
}
