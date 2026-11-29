<?php

declare(strict_types=1);

namespace App\Exceptions\LimitIncrease;

use App\Enums\LimitIncrease\LimitIncreaseRefusalReason;
use App\Exceptions\DomainRefusal;
use Carbon\CarbonInterface;

/**
 * A limit-increase step the rules refuse. It may point at the open request to follow instead
 * (MW-8.3 «يوجد طلب قائم») or at the earliest moment to try again (a 30-day wait, a reminder).
 */
final class LimitIncreaseRefused extends DomainRefusal
{
    public function __construct(
        public readonly LimitIncreaseRefusalReason $reason,
        public readonly ?string $existingRequestPublicId = null,
        public readonly ?CarbonInterface $availableAt = null,
    ) {
        parent::__construct($reason->value);
    }

    public function code(): string
    {
        return $this->reason->value;
    }

    public function userMessage(): string
    {
        return $this->reason->message([
            'date' => $this->availableAt?->copy()->setTimezone('Africa/Tripoli')->format('Y-m-d H:i') ?? '',
        ]);
    }

    public function field(): string
    {
        return 'limit_increase';
    }
}
