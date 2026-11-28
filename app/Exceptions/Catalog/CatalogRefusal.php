<?php

declare(strict_types=1);

namespace App\Exceptions\Catalog;

use App\Enums\Catalog\CatalogRefusalReason;
use App\Exceptions\DomainRefusal;

/**
 * An expected Catalog refusal (stock, publishing, bundles, moderation), named by its reason.
 * `details` carries safe specifics for the UI, e.g. the unmet publishing conditions.
 */
final class CatalogRefusal extends DomainRefusal
{
    /**
     * @param  array<string, int|string|list<string>>  $details
     */
    public function __construct(public readonly CatalogRefusalReason $reason, public readonly array $details = [])
    {
        parent::__construct($reason->value);
    }

    public function userMessage(): string
    {
        $replacements = array_filter($this->details, fn (mixed $value): bool => ! is_array($value));

        return (string) __("catalog.refusals.{$this->reason->value}", $replacements);
    }

    public function field(): string
    {
        return $this->reason->field();
    }
}
