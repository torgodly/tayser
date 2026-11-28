<?php

declare(strict_types=1);

namespace App\Support\Money;

use App\Enums\Plans\PlanDuration;
use Brick\Math\BigDecimal;
use Brick\Math\BigNumber;
use Brick\Math\RoundingMode;
use Brick\Money\Money;
use InvalidArgumentException;
use JsonSerializable;

/**
 * An amount of Libyan dinar, stored as integer dirham (1/1000 LYD), wrapping brick/money.
 * The only place that knows the currency and the rounding rules (ADR 0002).
 */
final readonly class Lyd implements JsonSerializable
{
    private const string CURRENCY = 'LYD';

    /** Customer prices and installments are rounded to 2 decimals (the nearest 10 dirham). */
    private const int PRICE_SCALE = 2;

    /** Shares and limits keep full dirham precision. */
    private const int DIRHAM_SCALE = 3;

    private const string SYMBOL = 'د.ل';

    private function __construct(private Money $money) {}

    public static function ofDirham(int $dirham): self
    {
        return new self(Money::ofMinor($dirham, self::CURRENCY));
    }

    /**
     * Parses a decimal amount such as `3750`, `3750.5` or `3,750.00`; more than 3 decimals is refused.
     */
    public static function of(string $amount): self
    {
        $trimmed = trim($amount);

        // Commas only as thousands separators: `3,750.00` yes, `1,5` (a decimal comma) never.
        if (preg_match('/^-?(\d{1,3}(,\d{3})+|\d+)(\.\d{1,3})?$/', $trimmed) !== 1) {
            throw new InvalidArgumentException("[{$amount}] is not a dinar amount.");
        }

        return new self(Money::of(str_replace(',', '', $trimmed), self::CURRENCY));
    }

    public static function zero(): self
    {
        return self::ofDirham(0);
    }

    public static function sum(self ...$amounts): self
    {
        return array_reduce($amounts, fn (self $total, self $amount): self => $total->plus($amount), self::zero());
    }

    public function dirham(): int
    {
        return $this->money->getMinorAmount()->toInt();
    }

    public function plus(self $other): self
    {
        return new self($this->money->plus($other->money));
    }

    public function minus(self $other): self
    {
        return new self($this->money->minus($other->money));
    }

    public function multipliedBy(int $quantity): self
    {
        return new self($this->money->multipliedBy($quantity));
    }

    public function isZero(): bool
    {
        return $this->money->isZero();
    }

    public function isNegative(): bool
    {
        return $this->money->isNegative();
    }

    public function equals(self $other): bool
    {
        return $this->money->isEqualTo($other->money);
    }

    public function isGreaterThan(self $other): bool
    {
        return $this->money->isGreaterThan($other->money);
    }

    public function isLessThanOrEqualTo(self $other): bool
    {
        return $this->money->isLessThanOrEqualTo($other->money);
    }

    /**
     * The customer price: this merchant price × (1 + rate), rounded half-up to 2 decimals
     * (ADR 0002 §4). Pass `$p` for installments and `$p->half()` for cash.
     */
    public function withMarkup(Rate $rate): self
    {
        return self::round($this->money->getAmount()->toBigRational()->multipliedBy($rate->fraction()->plus(1)), self::PRICE_SCALE);
    }

    /**
     * Tayser's share inside this customer amount: amount × rate / (1 + rate), rounded half-up to
     * 1 dirham (ADR 0002 §6). Pass `$p` for installments and `$p->half()` for cash sales.
     */
    public function shareAt(Rate $rate): self
    {
        $fraction = $rate->fraction()->dividedBy($rate->fraction()->plus(1));

        return self::round($this->money->getAmount()->toBigRational()->multipliedBy($fraction), self::DIRHAM_SCALE);
    }

    /**
     * This amount rounded half-up to 2 decimals: how an invoice line made of full-precision
     * shares is rounded once (ADR 0002 §6).
     */
    public function roundedToLine(): self
    {
        return self::round($this->money->getAmount(), self::PRICE_SCALE);
    }

    /**
     * A percentage of this amount rounded down to the dirham, so a limit never exceeds its policy
     * (e.g. 33% of the salary).
     */
    public function portion(Rate $rate): self
    {
        $amount = $this->money->getAmount()->toBigRational()->multipliedBy($rate->fraction());

        return self::round($amount, self::DIRHAM_SCALE, RoundingMode::Down);
    }

    /**
     * Splits this price into monthly installments rounded half-up to 2 decimals; the last
     * installment absorbs the difference, so the schedule always sums to the price (ADR 0002 §5).
     * The price must be positive and on the 2-decimal grid (a customer price, see withMarkup()).
     *
     * @return list<self>
     */
    public function installments(PlanDuration $duration): array
    {
        if (! $this->isGreaterThan(self::zero()) || $this->dirham() % 10 !== 0) {
            throw new InvalidArgumentException("Only a positive customer price on the 2-decimal grid can be split, got {$this->toDecimalString()}.");
        }

        $months = $duration->value;
        $regular = self::round($this->money->getAmount()->toBigRational()->dividedBy($months), self::PRICE_SCALE);
        $last = $this->minus($regular->multipliedBy($months - 1));

        if (! $last->isGreaterThan(self::zero())) {
            throw new InvalidArgumentException("{$this->toDecimalString()} is too small to split over {$months} months.");
        }

        return [...array_fill(0, $months - 1, $regular), $last];
    }

    /**
     * Display form with 2 decimals, grouped thousands, Latin digits and the dinar suffix: `4,500.00 د.ل`.
     */
    public function format(): string
    {
        $amount = $this->money->getAmount()->toScale(self::PRICE_SCALE, RoundingMode::HalfUp);
        $sign = $amount->isNegative() ? '-' : '';
        [$whole, $fraction] = explode('.', (string) $amount->abs());

        return $sign.number_format((int) $whole).'.'.$fraction.' '.self::SYMBOL;
    }

    /**
     * The exact amount in dinar with 3 decimals, e.g. `4500.000`.
     */
    public function toDecimalString(): string
    {
        return (string) $this->money->getAmount();
    }

    public function jsonSerialize(): int
    {
        return $this->dirham();
    }

    /**
     * @param  int<0, max>  $scale
     */
    private static function round(BigNumber $amount, int $scale, RoundingMode $mode = RoundingMode::HalfUp): self
    {
        $rounded = BigDecimal::of($amount->toBigRational()->toScale($scale, $mode));

        return new self(Money::of($rounded, self::CURRENCY));
    }
}
