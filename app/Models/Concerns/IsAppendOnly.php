<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use LogicException;

/**
 * A record that is written once and never updated or deleted through its model. Pair it with
 * `#[UseEloquentBuilder(AppendOnlyBuilder::class)]` for builder writes; database triggers, where
 * the table has them, cover every other path.
 */
trait IsAppendOnly
{
    public static function bootIsAppendOnly(): void
    {
        static::updating(fn (): never => throw new LogicException(static::class.' records are append-only.'));
        static::deleting(fn (): never => throw new LogicException(static::class.' records are append-only.'));
    }
}
