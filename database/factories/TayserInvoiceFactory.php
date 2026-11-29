<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Merchant;
use App\Models\TayserInvoice;
use App\States\Billing\Issued;
use App\States\Billing\Overdue;
use App\States\Billing\Paid;
use App\States\Billing\Upcoming;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A bare invoice row (no accruals or journal entries) for read-model and policy tests: the
 * November 2026 invoice of rules.md §5 (installments 46,800.00 → 7,800.00; cash 19,800.00 →
 * 1,800.00; 9,600.00 in all), issued. Real invoices go through IssueTayserInvoice.
 *
 * @extends Factory<TayserInvoice>
 */
class TayserInvoiceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'merchant_id' => Merchant::factory(),
            'reference' => fn (): string => sprintf('INV-TS-2026-11-%04d', fake()->unique()->numberBetween(1, 9999)),
            'period_start' => '2026-11-01',
            'sequence' => fn (array $attributes): int => (int) substr((string) $attributes['reference'], -4),
            'rate_bps' => 2000,
            'installment_base_amount' => 46_800_000,
            'installment_share_amount' => 7_800_000,
            'cash_base_amount' => 19_800_000,
            'cash_share_amount' => 1_800_000,
            'accrued_amount' => 9_600_000,
            'total_amount' => 9_600_000,
            'paid_amount' => 0,
            'status' => Issued::class,
            'issued_on' => '2026-12-01',
            'due_on' => '2026-12-07',
            'issued_at' => '2026-11-30 22:20:00',
        ];
    }

    /**
     * The invoice of another Tripoli month, with its issue and due dates.
     */
    public function forMonth(string $month): static
    {
        $period = CarbonImmutable::parse("{$month}-01");

        return $this->state(fn (): array => [
            'reference' => sprintf('INV-TS-%s-%04d', $period->format('Y-m'), fake()->unique()->numberBetween(1, 9999)),
            'period_start' => $period->toDateString(),
            'issued_on' => $period->addMonth()->toDateString(),
            'due_on' => $period->addMonth()->subDay()->addDays(7)->toDateString(),
            'issued_at' => $period->addMonth()->subHours(2),
        ]);
    }

    public function amount(int $totalAmount): static
    {
        return $this->state([
            'installment_base_amount' => $totalAmount * 6, 'installment_share_amount' => $totalAmount,
            'cash_base_amount' => 0, 'cash_share_amount' => 0, 'accrued_amount' => $totalAmount, 'total_amount' => $totalAmount,
        ]);
    }

    public function upcoming(): static
    {
        return $this->state(['status' => Upcoming::class, 'issued_at' => null]);
    }

    public function overdue(): static
    {
        return $this->state(['status' => Overdue::class, 'reminder_count' => 1, 'last_reminded_at' => now()]);
    }

    public function paid(): static
    {
        return $this->state(fn (array $attributes): array => ['status' => Paid::class, 'paid_amount' => $attributes['total_amount'], 'paid_at' => now()]);
    }
}
