<?php

declare(strict_types=1);

namespace App\Data\Governance;

use Carbon\CarbonImmutable;

/**
 * A sensitive value as one viewer may see it right now: masked, or revealed until a time.
 */
final readonly class SensitiveValue
{
    public function __construct(public string $display, public ?CarbonImmutable $revealedUntil) {}

    public function isRevealed(): bool
    {
        return $this->revealedUntil !== null;
    }

    /**
     * @return array{display: string, revealed: bool, revealed_until: string|null}
     */
    public function toArray(): array
    {
        return [
            'display' => $this->display,
            'revealed' => $this->isRevealed(),
            'revealed_until' => $this->revealedUntil?->toIso8601String(),
        ];
    }
}
