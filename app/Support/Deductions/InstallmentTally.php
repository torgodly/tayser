<?php

declare(strict_types=1);

namespace App\Support\Deductions;

use App\Models\Installment;
use App\Support\Money\Lyd;
use Illuminate\Database\Eloquent\Builder;

/**
 * Counts and amounts of a set of installments by status, read in one grouped query, for the KPI
 * tabs of B-5.0, B-5.3 and MW-6.0.
 */
final readonly class InstallmentTally
{
    /**
     * @param  array<string, array{count: int, amount: int}>  $byStatus
     */
    private function __construct(private array $byStatus) {}

    /**
     * @param  Builder<Installment>  $installments
     */
    public static function of(Builder $installments): self
    {
        $rows = (clone $installments)->toBase()->reorder()
            ->selectRaw('installments.status as status, count(*) as installment_count, coalesce(sum(installments.amount), 0) as total_amount')
            ->groupBy('installments.status')->get();

        $byStatus = [];

        foreach ($rows as $row) {
            $byStatus[(string) $row->status] = ['count' => (int) $row->installment_count, 'amount' => (int) $row->total_amount];
        }

        return new self($byStatus);
    }

    /**
     * @param  list<string>  $statuses  every status when empty
     */
    public function count(array $statuses = []): int
    {
        return array_sum(array_column($this->pick($statuses), 'count'));
    }

    /**
     * @param  list<string>  $statuses  every status when empty
     */
    public function amount(array $statuses = []): Lyd
    {
        return Lyd::ofDirham(array_sum(array_column($this->pick($statuses), 'amount')));
    }

    /**
     * @param  list<string>  $statuses
     * @return array{count: int, amount: int}
     */
    public function figure(array $statuses = []): array
    {
        return ['count' => $this->count($statuses), 'amount' => $this->amount($statuses)->dirham()];
    }

    /**
     * @param  list<string>  $statuses
     * @return list<array{count: int, amount: int}>
     */
    private function pick(array $statuses): array
    {
        return array_values($statuses === [] ? $this->byStatus : array_intersect_key($this->byStatus, array_flip($statuses)));
    }
}
