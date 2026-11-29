<?php

declare(strict_types=1);

namespace App\Data\Billing;

use App\Enums\Billing\AssistantAlertType;
use App\Support\Money\Lyd;

/**
 * One finding of the accounting assistant: a reconciliation difference (the two figures that
 * disagree), or a late item with its reference and how many days it is late.
 */
final readonly class AssistantAlert
{
    public function __construct(
        public AssistantAlertType $type,
        public ?Lyd $expected = null,
        public ?Lyd $actual = null,
        public ?string $reference = null,
        public int $days = 0,
    ) {}

    public function difference(): ?Lyd
    {
        return $this->expected === null || $this->actual === null ? null : $this->actual->minus($this->expected);
    }

    public function message(?string $locale = null): string
    {
        return __('billing.assistant.'.$this->type->value, [
            'expected' => $this->expected?->format() ?? '',
            'actual' => $this->actual?->format() ?? '',
            'reference' => (string) $this->reference,
            'days' => (string) $this->days,
        ], $locale);
    }
}
