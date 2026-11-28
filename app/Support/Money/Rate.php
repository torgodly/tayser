<?php

declare(strict_types=1);

namespace App\Support\Money;

use Brick\Math\BigRational;
use InvalidArgumentException;

/**
 * A percentage stored as integer basis points (20% = 2000, ADR 0002 §1), kept as an exact
 * fraction so derived rates such as p/2 never lose precision.
 */
final readonly class Rate
{
    private const int BASIS_POINTS_PER_UNIT = 10_000;

    private function __construct(private BigRational $fraction) {}

    public static function ofBasisPoints(int $basisPoints): self
    {
        if ($basisPoints < 0 || $basisPoints > self::BASIS_POINTS_PER_UNIT) {
            throw new InvalidArgumentException("A rate must be between 0 and 10000 basis points, got {$basisPoints}.");
        }

        return new self(BigRational::of("{$basisPoints}/".self::BASIS_POINTS_PER_UNIT));
    }

    /**
     * Half of this rate: the cash markup p/2 (ADR 0002 §4).
     */
    public function half(): self
    {
        return new self($this->fraction->dividedBy(2));
    }

    /**
     * The rate as an exact fraction of one (20% → 1/5).
     */
    public function fraction(): BigRational
    {
        return $this->fraction;
    }
}
