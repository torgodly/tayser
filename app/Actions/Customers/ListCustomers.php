<?php

declare(strict_types=1);

namespace App\Actions\Customers;

use App\Data\Customers\CustomerListCriteria;
use App\Enums\Identity\Portal;
use App\Models\Customer;
use App\Models\User;
use App\Support\Database\ContainsText;
use App\Support\Phone\LibyanPhone;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Customers as a bank sees them (its own, B3-01) or as Tayser monitors them (every bank, A2-01).
 * Search matches a name, an exact phone number or an exact national ID (through its hash), so the
 * sensitive values are never compared in clear. Newest first, eager-loaded.
 */
class ListCustomers
{
    use AsAction;

    /**
     * @return LengthAwarePaginator<int, Customer>
     */
    public function handle(User $actor, CustomerListCriteria $criteria = new CustomerListCriteria): LengthAwarePaginator
    {
        Gate::forUser($actor)->authorize('viewAny', Customer::class);
        $bank = $actor->portal() === Portal::Bank ? $actor->organization : $criteria->bank;

        return Customer::query()
            ->with('bank')
            ->when($bank !== null, fn (Builder $query) => $query->whereBelongsTo($bank))
            ->when($criteria->status !== null, fn (Builder $query) => $query->where('status', $criteria->status))
            ->when($criteria->search !== null && trim($criteria->search) !== '', fn (Builder $query) => $this->search($query, trim((string) $criteria->search)))
            ->latest('id')
            ->paginate($criteria->perPage);
    }

    /**
     * @param  Builder<Customer>  $query
     */
    private function search(Builder $query, string $term): void
    {
        $phone = LibyanPhone::parse($term)?->formatE164();

        $query->where(fn (Builder $match) => $match
            ->where(fn (Builder $byName) => ContainsText::where($byName, 'name', $term))
            ->when($phone !== null, fn (Builder $byPhone) => $byPhone->orWhere('phone', $phone))
            ->when(preg_match('/^\d{12}$/', $term) === 1, fn (Builder $byId) => $byId->orWhere('national_id_hash', Customer::hashNationalId($term))));
    }
}
