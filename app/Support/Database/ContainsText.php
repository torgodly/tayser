<?php

declare(strict_types=1);

namespace App\Support\Database;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * The one free-text search of the app: "column contains term", case-insensitive and with `%`, `_`
 * and `\` in the term matched literally, the same on PostgreSQL (where LIKE is case-sensitive) and
 * SQLite. Both sides are lowered and the escape character is declared explicitly.
 */
final class ContainsText
{
    /**
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @param  literal-string  $column  a column name written in the code, never user input
     */
    public static function where(Builder $query, string $column, string $term, string $boolean = 'and'): void
    {
        $pattern = '%'.addcslashes(mb_strtolower($term), '%_\\').'%';

        $query->whereRaw('lower('.$column.") like ? escape '\\'", [$pattern], $boolean);
    }

    /**
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @param  literal-string  $column
     */
    public static function orWhere(Builder $query, string $column, string $term): void
    {
        self::where($query, $column, $term, 'or');
    }
}
