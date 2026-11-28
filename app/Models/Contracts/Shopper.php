<?php

declare(strict_types=1);

namespace App\Models\Contracts;

/**
 * A customer as the Catalog sees one: someone who asks product questions and reports products.
 * The Customers domain's Customer implements it; the catalog only stores a morph to it and
 * never shows the full name publicly (MW-10.2).
 */
interface Shopper
{
    /**
     * The public, abbreviated name shown under a question, e.g. «سالم و.».
     */
    public function shopperDisplayName(): string;
}
