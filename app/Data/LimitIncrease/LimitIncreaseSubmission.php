<?php

declare(strict_types=1);

namespace App\Data\LimitIncrease;

use App\Enums\LimitIncrease\LimitIncreaseReason;
use App\Models\Contracts\LimitIncreaseSource;
use App\Models\Customer;
use App\Support\Money\Lyd;
use Illuminate\Database\Eloquent\Model;

/**
 * What the merchant sends for a new request (MW-8.1): the customer, the monthly increase asked
 * for, one reason (with a short text for «سبب آخر»), and, when opened from an over-limit sale or
 * order, that sale and its original shortfall (MW-9.2 «ضاع بسبب الحد»).
 */
final readonly class LimitIncreaseSubmission
{
    public function __construct(
        public Customer $customer,
        public Lyd $requestedIncrease,
        public LimitIncreaseReason $reason,
        public ?string $reasonNote = null,
        public (Model&LimitIncreaseSource)|null $source = null,
        public ?Lyd $shortfall = null,
    ) {}

    public function note(): ?string
    {
        $note = $this->reasonNote === null ? null : trim($this->reasonNote);

        return $note === '' ? null : $note;
    }
}
