<?php

declare(strict_types=1);

namespace App\Support\Customers;

use App\Models\Customer;

/**
 * The customer row locked for the rest of the caller's transaction: the lock every capacity hold,
 * order transition and limit increase takes on the customer (ADR 0006, Orders §6).
 *
 * On PostgreSQL it is `FOR NO KEY UPDATE`: it still excludes every other writer of the row (and
 * this same lock in other transactions), but not the `FOR KEY SHARE` lock that inserting a row
 * referencing the customer (an order, a hold, a checkout) takes for its foreign key. A plain
 * `FOR UPDATE` conflicts with that key-share lock, which is how two placements that had each
 * inserted their orders deadlocked on the customer. Other databases get `FOR UPDATE`.
 */
final class LockedCustomer
{
    /**
     * @param  list<string>  $with
     */
    public static function lock(int $customerId, array $with = []): Customer
    {
        $query = Customer::query()->with($with)->whereKey($customerId);

        $query = $query->getModel()->getConnection()->getDriverName() === 'pgsql'
            ? $query->lock('for no key update')
            : $query->lockForUpdate();

        return $query->firstOrFail();
    }
}
