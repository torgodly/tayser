<?php

declare(strict_types=1);

namespace App\Support\Database;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * An Eloquent builder that can read and insert but never update or delete rows. The database
 * triggers enforce the same rule for every other code path.
 *
 * @template TModel of Model
 *
 * @extends Builder<TModel>
 */
class AppendOnlyBuilder extends Builder
{
    /**
     * @param  array<string, mixed>  $values
     */
    public function update(array $values): int
    {
        throw new LogicException('Append-only records cannot be updated.');
    }

    public function delete(): mixed
    {
        throw new LogicException('Append-only records cannot be deleted.');
    }

    public function forceDelete(): mixed
    {
        throw new LogicException('Append-only records cannot be deleted.');
    }
}
