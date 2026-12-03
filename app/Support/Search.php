<?php

namespace App\Support;

use Illuminate\Contracts\Database\Query\Builder as BuilderContract;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;

/**
 * Case-insensitive "contains" search for the admin screens.
 *
 * The term the visitor typed is always a bound parameter: nothing a search box can reach is
 * ever written into a statement.
 *
 * Case-insensitivity comes from the column collation (`utf8mb4_unicode_ci`) for ordinary
 * columns; translated JSON fields are compared in lower case (see like()).
 */
class Search
{
    /**
     * Add `column LIKE %term%` to a query, with the term bound.
     *
     * @param  EloquentBuilder<*>|BuilderContract  $query
     */
    public static function like($query, string $column, string $term, bool $or = false)
    {
        $bound = '%'.trim($term).'%';

        // A translated field ("name->en") is read out of JSON. On MySQL 8 that value has a
        // binary collation, so LIKE would be case-sensitive ("gaming" missing "Gaming"):
        // both sides are compared in lower case. The column is quoted by the grammar and
        // the term is still a bound parameter.
        if (str_contains($column, '->')) {
            $base = $query instanceof EloquentBuilder ? $query->getQuery() : $query;
            $sql = 'lower('.$base->getGrammar()->wrap($column).') like ?';
            $value = [mb_strtolower($bound)];

            return $or ? $query->orWhereRaw($sql, $value) : $query->whereRaw($sql, $value);
        }

        return $or
            ? $query->orWhere($column, 'like', $bound)
            : $query->where($column, 'like', $bound);
    }

    /**
     * The same across several columns: matches when any of them contains the term.
     *
     * @param  EloquentBuilder<*>|BuilderContract  $query
     * @param  array<int, string>  $columns
     */
    public static function likeAny($query, array $columns, string $term)
    {
        return $query->where(function ($inner) use ($columns, $term) {
            foreach (array_values($columns) as $i => $column) {
                self::like($inner, $column, $term, or: $i > 0);
            }
        });
    }
}
